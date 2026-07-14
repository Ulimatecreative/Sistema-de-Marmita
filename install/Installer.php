<?php
declare(strict_types=1);

final class Installer
{
    private string $lockFile;
    private string $envFile;

    public function __construct()
    {
        $this->lockFile = BASE_PATH . '/storage/install.lock';
        $this->envFile = BASE_PATH . '/.env';
    }

    public function handle(): never
    {
        if ($this->isLocked()) { $this->render(null, null, true); exit; }
        $error = null; $success = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf($_POST['_csrf'] ?? null)) $error = 'Sessão expirada. Atualize a página e tente novamente.';
            else try { $this->install($_POST); $success = 'Instalação concluída. O instalador foi bloqueado.'; } catch (Throwable $e) { $error = $e->getMessage(); }
        }
        $this->render($error, $success, false); exit;
    }

    private function install(array $input): void
    {
        $requirements = $this->requirements(); $failed = array_filter($requirements, fn($item) => !$item['ok']);
        if ($failed) throw new RuntimeException('Corrija os requisitos destacados antes de continuar.');
        $host = trim((string)($input['db_host'] ?? '')); $port = trim((string)($input['db_port'] ?? '3306')); $name = trim((string)($input['db_name'] ?? '')); $user = trim((string)($input['db_user'] ?? '')); $pass = (string)($input['db_pass'] ?? '');
        $company = trim((string)($input['company_name'] ?? '')); $appUrl = trim((string)($input['app_url'] ?? '')); $timezone = trim((string)($input['app_timezone'] ?? 'America/Sao_Paulo')); $adminName = trim((string)($input['admin_name'] ?? '')); $adminEmail = trim((string)($input['admin_email'] ?? '')); $adminPass = (string)($input['admin_password'] ?? ''); $adminConfirm = (string)($input['admin_password_confirmation'] ?? '');
        if ($host === '' || !ctype_digit($port) || (int)$port < 1 || (int)$port > 65535 || !preg_match('/^[A-Za-z0-9_]+$/', $name)) throw new InvalidArgumentException('Informe host, porta e um nome de banco válido.');
        if ($company === '' || mb_strlen($company) > 150 || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || $adminName === '') throw new InvalidArgumentException('Informe os dados da empresa e um administrador válido.');
        if (strlen($adminPass) < 8 || $adminPass !== $adminConfirm) throw new InvalidArgumentException('A senha deve ter pelo menos 8 caracteres e as confirmações devem coincidir.');
        if ($timezone !== '' && !in_array($timezone, timezone_identifiers_list(), true)) throw new InvalidArgumentException('Fuso horário inválido.');
        try { $server = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false]); $server->exec('CREATE DATABASE IF NOT EXISTS `' . $name . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'); $pdo = new PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]); } catch (Throwable) { throw new RuntimeException('Não foi possível conectar ou criar o banco informado. Verifique os dados e as permissões do usuário.'); }
        $env = ['APP_NAME'=>$company,'APP_ENV'=>'production','APP_URL'=>$appUrl,'APP_TIMEZONE'=>$timezone ?: 'America/Sao_Paulo','DB_HOST'=>$host,'DB_PORT'=>$port,'DB_NAME'=>$name,'DB_USER'=>$user,'DB_PASS'=>$pass]; $this->writeEnv($env); foreach($env as $key=>$value) putenv($key.'='.$value);
        try { (new MigrationRunner($pdo, BASE_PATH.'/database'))->migrate(); $hash=password_hash($adminPass, PASSWORD_DEFAULT); $stmt=$pdo->prepare("INSERT INTO admin_users(name,email,password_hash,role,active) VALUES(:name,:email,:hash,'admin',1) ON DUPLICATE KEY UPDATE name=VALUES(name),password_hash=VALUES(password_hash),role='admin',active=1"); $stmt->execute(['name'=>$adminName,'email'=>$adminEmail,'hash'=>$hash]); if ($adminEmail !== 'admin@demo.local') $pdo->prepare("DELETE FROM admin_users WHERE email='admin@demo.local'")->execute(); $pdo->prepare("INSERT INTO company_settings(id,company_name) VALUES(1,:company) ON DUPLICATE KEY UPDATE company_name=VALUES(company_name)")->execute(['company'=>$company]); } catch (Throwable $e) { throw new RuntimeException('A instalação não foi concluída. Revise o banco e tente novamente. Detalhe: '.preg_replace('/\s+/', ' ', $e->getMessage())); }
        $dir=dirname($this->lockFile);if(!is_dir($dir))mkdir($dir,0700,true);if(file_put_contents($this->lockFile,json_encode(['installed_at'=>date(DATE_ATOM),'app_url'=>$appUrl],JSON_UNESCAPED_SLASHES),LOCK_EX)===false)throw new RuntimeException('Não foi possível criar o bloqueio do instalador.');
    }

    private function requirements(): array { return [['label'=>'PHP 8.3 ou superior','ok'=>version_compare(PHP_VERSION,'8.3.0','>=')],['label'=>'PDO MySQL','ok'=>extension_loaded('pdo_mysql')],['label'=>'Mbstring','ok'=>extension_loaded('mbstring')],['label'=>'Fileinfo','ok'=>extension_loaded('fileinfo')],['label'=>'GD','ok'=>extension_loaded('gd')],['label'=>'Dependências do Composer','ok'=>is_file(BASE_PATH.'/vendor/autoload.php')],['label'=>'Pasta storage gravável','ok'=>is_dir(BASE_PATH.'/storage')&&is_writable(BASE_PATH.'/storage')],['label'=>'Pasta uploads gravável','ok'=>is_dir(BASE_PATH.'/uploads')&&is_writable(BASE_PATH.'/uploads')]]; }
    private function isLocked(): bool { if(is_file($this->lockFile))return true;try{$host=getenv('DB_HOST')?:'127.0.0.1';$port=getenv('DB_PORT')?:'3306';$name=getenv('DB_NAME')?:'sistema_marmita';$user=getenv('DB_USER')?:'root';$pass=getenv('DB_PASS')?:'';$pdo=new PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$stmt=$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='schema_migrations'");return (int)$stmt->fetchColumn()===1;}catch(Throwable){return false;} }
    private function writeEnv(array $values): void { $tmp=$this->envFile.'.tmp-'.bin2hex(random_bytes(5));$content="";foreach($values as $key=>$value)$content.=$key.'='.str_replace(["\\","\n","\r"],["\\\\","",""],(string)$value)."\n";if(file_put_contents($tmp,$content,LOCK_EX)===false||!rename($tmp,$this->envFile)){@unlink($tmp);throw new RuntimeException('Não foi possível gravar a configuração do ambiente.');} }
    private function render(?string $error,?string $success,bool $locked): void { $requirements=$this->requirements(); require BASE_PATH.'/install/view.php'; }
}
