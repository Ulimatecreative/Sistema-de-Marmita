<?php
declare(strict_types=1);

final class Backup
{
    private string $directory;
    public function __construct()
    {
        $this->directory=BASE_PATH.'/storage/backups';
        if(!is_dir($this->directory))mkdir($this->directory,0700,true);
    }
    public function list(): array
    {
        $files=glob($this->directory.'/backup-*.sql')?:[];usort($files,fn($a,$b)=>filemtime($b)<=>filemtime($a));
        return array_map(fn($file)=>['name'=>basename($file),'size'=>filesize($file),'created_at'=>filemtime($file)],$files);
    }
    public function create(): string
    {
        $file=$this->directory.'/backup-'.date('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sql';$defaults=$this->credentialsFile();$dump=getenv('MYSQLDUMP_PATH')?:'C:\\wamp64\\bin\\mysql\\mysql8.4.7\\bin\\mysqldump.exe';$db=getenv('DB_NAME')?:'sistema_marmita';
        $command=escapeshellarg($dump).' --defaults-extra-file='.escapeshellarg($defaults).' --single-transaction --routines --triggers --hex-blob '.escapeshellarg($db);$handle=fopen($file,'wb');$stderr=['pipe','w'];$process=proc_open($command,[1=>$handle,2=>$stderr],$pipes);if(!is_resource($process)){fclose($handle);@unlink($file);@unlink($defaults);throw new RuntimeException('Não foi possível iniciar o backup do banco.');}$error=stream_get_contents($pipes[2]);fclose($pipes[2]);$code=proc_close($process);fclose($handle);@unlink($defaults);if($code!==0){@unlink($file);throw new RuntimeException('O MySQL não conseguiu gerar o backup: '.trim((string)$error));}return $file;
    }
    public function restore(string $file): void
    {
        $defaults=$this->credentialsFile();$mysql=getenv('MYSQL_PATH')?:'C:\\wamp64\\bin\\mysql\\mysql8.4.7\\bin\\mysql.exe';$db=getenv('DB_NAME')?:'sistema_marmita';$command=escapeshellarg($mysql).' --defaults-extra-file='.escapeshellarg($defaults).' '.escapeshellarg($db);$input=fopen($file,'rb');$stderr=['pipe','w'];$process=proc_open($command,[0=>$input,1=>['pipe','w'],2=>$stderr],$pipes);if(!is_resource($process)){fclose($input);@unlink($defaults);throw new RuntimeException('Não foi possível iniciar a restauração.');}$error=stream_get_contents($pipes[2]);fclose($pipes[2]);fclose($input);if(isset($pipes[1])&&is_resource($pipes[1]))fclose($pipes[1]);$code=proc_close($process);@unlink($defaults);if($code!==0)throw new RuntimeException('O MySQL recusou o arquivo de restauração: '.trim((string)$error));
    }
    public function pathForDownload(string $name): ?string
    {
        if(!preg_match('/^backup-[a-zA-Z0-9._-]+\.sql$/',$name))return null;$file=$this->directory.'/'.$name;return is_file($file)?$file:null;
    }
    private function credentialsFile(): string
    {
        $file=tempnam($this->directory,'mysql-');$host=getenv('DB_HOST')?:'127.0.0.1';$port=getenv('DB_PORT')?:'3306';$user=getenv('DB_USER')?:'root';$pass=getenv('DB_PASS')?:'';$content="[client]\nhost=".$host."\nport=".$port."\nuser=".$user."\npassword=".$pass."\n";file_put_contents($file,$content);@chmod($file,0600);return $file;
    }
}
