<?php
declare(strict_types=1);

final class BackupController
{
    public function __construct(private Backup $backups, private AccessLog $logs) {}
    public function index(): void { require_admin();$limit=list_limit($_GET['limit']??20);$files=array_slice($this->backups->list(),0,$limit);render('backups/index',compact('files','limit')); }
    public function generate(): never
    {
        require_admin();if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf($_POST['_csrf']??null)){flash('error','Requisição inválida ou sessão expirada.');redirect('backups');}
        try{$file=$this->backups->create();$this->logs->record((int)admin_user()['id'],'backup_generated',admin_user()['email']);$this->downloadFile($file);}catch(Throwable $e){$this->logs->record((int)admin_user()['id'],'backup_failed',admin_user()['email']);flash('error','Não foi possível gerar o backup.');redirect('backups');}
    }
    public function download(): never
    {
        require_admin();$file=$this->backups->pathForDownload((string)($_GET['file']??''));if(!$file){http_response_code(404);echo 'Backup não encontrado.';exit;}$this->downloadFile($file);
    }
    public function restore(): void
    {
        require_admin();if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf($_POST['_csrf']??null)){flash('error','Requisição inválida ou sessão expirada.');redirect('backups');}if(($_POST['confirmation']??'')!=='RESTAURAR'){flash('error','Digite RESTAURAR para confirmar a operação.');redirect('backups');}$file=$_FILES['backup']??null;$mime=$file&&is_uploaded_file((string)($file['tmp_name']??''))?(new finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']):null;if(!$file||($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||(int)($file['size']??0)>52428800||strtolower(pathinfo((string)$file['name'],PATHINFO_EXTENSION))!=='sql'||!in_array($mime,['text/plain','application/sql','application/octet-stream'],true)){flash('error','Envie um arquivo .sql válido de até 50 MB.');redirect('backups');}$temp=BASE_PATH.'/storage/backups/restore-'.bin2hex(random_bytes(10)).'.sql';try{if(!move_uploaded_file((string)$file['tmp_name'],$temp))throw new RuntimeException('Não foi possível receber o arquivo.');$this->backups->restore($temp);$this->logs->record((int)admin_user()['id'],'backup_restored',admin_user()['email']);flash('success','Banco restaurado com sucesso.');}catch(Throwable $e){$this->logs->record((int)admin_user()['id'],'backup_restore_failed',admin_user()['email']);flash('error','Não foi possível restaurar o banco.');}finally{@unlink($temp);}redirect('backups');
    }
    private function downloadFile(string $file): never {header('Content-Type: application/sql');header('Content-Disposition: attachment; filename="'.basename($file).'"');header('Content-Length: '.filesize($file));readfile($file);exit;}
}
