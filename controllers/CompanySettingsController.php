<?php
declare(strict_types=1);
final class CompanySettingsController
{
    public function __construct(private CompanySettings $settings, private MigrationRunner $migrations) {}
    public function index(): void { require_admin();$company=$this->settings->get();$migrationStatus=[];$migrationError=null;try{$migrationStatus=$this->migrations->statusReadOnly();}catch(Throwable $e){$migrationError=$e->getMessage();}render('company-settings/index',compact('company','migrationStatus','migrationError')); }
    public function save(): void
    {
        require_admin();if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf($_POST['_csrf']??null)){flash('error','Requisição inválida ou sessão expirada.');redirect('configuracoes');}
        $company=$this->settings->get();$name=trim((string)($_POST['company_name']??''));$phone=trim((string)($_POST['phone']??''));$email=trim((string)($_POST['email']??''));$address=trim((string)($_POST['address']??''));
        if($name===''||mb_strlen($name)>150||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))){flash('error','Informe um nome válido e, se preenchido, um e-mail válido.');redirect('configuracoes');}
        $logoPath=$company['logo_path']??null;
        if(!empty($_FILES['logo']['name'])){$file=$_FILES['logo'];if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||(int)($file['size']??0)>2097152){flash('error','O logo deve ser uma imagem de até 2 MB.');redirect('configuracoes');}$mime=(new finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);$extensions=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];if(!isset($extensions[$mime])||@getimagesize((string)$file['tmp_name'])===false){flash('error','Envie um logo PNG, JPG ou WEBP válido.');redirect('configuracoes');}$dir=BASE_PATH.'/uploads/company';if(!is_dir($dir))mkdir($dir,0750,true);$filename='logo-'.bin2hex(random_bytes(12)).'.'.$extensions[$mime];if(!move_uploaded_file((string)$file['tmp_name'],$dir.'/'.$filename)){flash('error','Não foi possível salvar o logo.');redirect('configuracoes');}if($logoPath&&is_file(BASE_PATH.'/'.ltrim((string)$logoPath,'/')))@unlink(BASE_PATH.'/'.ltrim((string)$logoPath,'/'));$logoPath='uploads/company/'.$filename;}
        $this->settings->save(['company_name'=>$name,'logo_path'=>$logoPath,'phone'=>$phone,'email'=>$email,'address'=>$address]);flash('success','Configurações da empresa salvas com sucesso.');redirect('configuracoes');
    }
}
