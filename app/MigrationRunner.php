<?php
declare(strict_types=1);

final class MigrationRunner
{
    public function __construct(private PDO $db, private string $directory) {}

    public function status(): array
    {
        $this->ensureTrackingTable();
        $applied=$this->applied();$result=[];
        foreach($this->files() as $migration){$record=$applied[$migration['version']]??null;if($record&&hash_equals($record['checksum'],$migration['checksum']))$state='applied';elseif($record)$state='checksum_mismatch';else $state='pending';$result[]=$migration+['state'=>$state,'applied_at'=>$record['applied_at']??null];}
        $this->assertNoChecksumMismatch($result);return $result;
    }

    public function statusReadOnly(): array
    {
        $exists=$this->db->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='schema_migrations'");$exists->execute();if((int)$exists->fetchColumn()!==1)throw new RuntimeException('A tabela de controle das migrações ainda não existe. Execute a CLI antes de consultar o painel.');
        $applied=$this->applied();$result=[];foreach($this->files() as $migration){$record=$applied[$migration['version']]??null;$state=$record?(hash_equals($record['checksum'],$migration['checksum'])?'applied':'checksum_mismatch'):'pending';$result[]=$migration+['state'=>$state,'applied_at'=>$record['applied_at']??null];}return $result;
    }

    public function baseline(): array
    {
        $this->ensureTrackingTable();$applied=$this->applied();$marked=[];
        foreach($this->files() as $migration){if(isset($applied[$migration['version']])){if(!hash_equals($applied[$migration['version']]['checksum'],$migration['checksum']))throw new RuntimeException('Checksum divergente na migração '.$migration['filename'].'.');continue;}$this->record($migration,0.0);$marked[]=$migration['filename'];}
        return $marked;
    }

    public function migrate(): array
    {
        $this->ensureTrackingTable();$status=$this->status();$executed=[];
        foreach($status as $migration){if($migration['state']==='applied')continue;if($migration['state']!=='pending')throw new RuntimeException('Migração inválida: '.$migration['filename'].'.');$started=microtime(true);$sql=file_get_contents($migration['path']);if($sql===false)throw new RuntimeException('Não foi possível ler '.$migration['filename'].'.');try{$this->db->beginTransaction();$this->executeStatements($sql);$elapsed=(microtime(true)-$started)*1000;$this->record($migration,$elapsed);if($this->db->inTransaction())$this->db->commit();$executed[]=['filename'=>$migration['filename'],'execution_time_ms'=>$elapsed];}catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw new RuntimeException('Erro na migração '.$migration['filename'].': '.$e->getMessage(),0,$e);}}
        return $executed;
    }

    private function ensureTrackingTable(): void
    {
        $file=$this->directory.'/000_migration_tracking.sql';$sql=file_get_contents($file);if($sql===false)throw new RuntimeException('Migração 000 não encontrada.');$this->executeStatements($sql);
    }
    private function files(): array
    {
        $files=glob($this->directory.'/*.sql')?:[];$result=[];foreach($files as $path){$filename=basename($path);if(!preg_match('/^(\d+)_.*\.sql$/',$filename,$match))continue;$result[]=['version'=>(int)$match[1],'filename'=>$filename,'path'=>$path,'checksum'=>hash_file('sha256',$path)];}usort($result,fn($a,$b)=>$a['version']<=>$b['version']);$versions=[];foreach($result as $migration){if(isset($versions[$migration['version']]))throw new RuntimeException('Versão duplicada: '.$migration['version'].'.');$versions[$migration['version']]=true;}return $result;
    }
    private function applied(): array
    {
        $rows=$this->db->query('SELECT version,filename,checksum,applied_at FROM schema_migrations ORDER BY version')->fetchAll();$result=[];foreach($rows as $row)$result[(int)$row['version']]=$row;return $result;
    }
    private function record(array $migration,float $elapsed): void
    {
        $stmt=$this->db->prepare('INSERT INTO schema_migrations(version,filename,checksum,execution_time_ms) VALUES(:version,:filename,:checksum,:elapsed)');$stmt->execute(['version'=>$migration['version'],'filename'=>$migration['filename'],'checksum'=>$migration['checksum'],'elapsed'=>round($elapsed,3)]);
    }
    private function assertNoChecksumMismatch(array $status): void {foreach($status as $migration)if($migration['state']==='checksum_mismatch')throw new RuntimeException('Checksum divergente na migração '.$migration['filename'].'. Restaure o arquivo original ou faça uma revisão manual.');}
    private function executeStatements(string $sql): void
    {
        $statements=[];$buffer='';$length=strlen($sql);$quote=null;$lineComment=false;$blockComment=false;
        for($i=0;$i<$length;$i++){ $char=$sql[$i];$next=$i+1<$length?$sql[$i+1]:''; if($lineComment){$buffer.=$char;if($char==="\n")$lineComment=false;continue;} if($blockComment){if($char==='*'&&$next==='/'){$buffer.='*/';$i++;$blockComment=false;}else$buffer.=$char;continue;} if($quote!==null){$buffer.=$char;if($char==='\\'&&$i+1<$length){$buffer.=$sql[++$i];continue;}if($char===$quote){if($i+1<$length&&$sql[$i+1]===$quote){$buffer.=$sql[++$i];}else$quote=null;}continue;}if(($char==='-'&&$next==='-'&&($i+2>=$length||ctype_space($sql[$i+2])))||$char==='#'){$lineComment=true;$buffer.=$char;if($char==='-'){$buffer.=$next;$i++;}continue;}if($char==='/'&&$next==='*'){$blockComment=true;$buffer.='/*';$i++;continue;}if($char==="'"||$char==='"'||$char==='`'){$quote=$char;$buffer.=$char;continue;}if($char===';'){if(trim($buffer)!=='')$statements[]=trim($buffer);$buffer='';continue;}$buffer.=$char;}
        if(trim($buffer)!=='')$statements[]=trim($buffer);foreach($statements as $statement)$this->db->exec($statement);
    }
}
