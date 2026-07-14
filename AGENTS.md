# Sistema Marmita — Instruções para Agentes

## Visão geral

O Sistema Marmita é uma aplicação administrativa para gestão de clientes, produtos, pedidos, produção, entregas e financeiro.

Stack principal:

- PHP 8.3 ou superior
- MySQL/MariaDB compatível
- MVC manual
- PDO com consultas preparadas
- Bootstrap 5
- jQuery e AJAX
- Composer
- PHPMailer
- Dompdf

## Estrutura do projeto

- `app/`: helpers, serviços e componentes compartilhados.
- `config/`: configuração da aplicação e conexão com o banco.
- `controllers/`: controladores das rotas.
- `models/`: acesso a dados e regras de domínio.
- `views/`: telas HTML/PHP.
- `database/`: migrações SQL numeradas.
- `public/`: front controller e assets públicos.
- `install/`: instalador para novos clientes.
- `storage/`: sessões, backups e arquivos internos.
- `uploads/`: arquivos enviados pelo sistema.
- `cli/`: comandos de manutenção, incluindo migrações.

## Regras obrigatórias

1. Audite a implementação existente antes de alterar qualquer coisa.
2. Reutilize a arquitetura e o código funcional já existente.
3. Implemente somente um módulo por vez.
4. Não recrie funcionalidades que já funcionam.
5. Não apague dados, tabelas ou colunas existentes.
6. Use migrações incrementais para mudanças de banco.
7. Use PDO e consultas preparadas para qualquer operação SQL.
8. Valide CSRF em todas as operações POST.
9. Proteja páginas administrativas com `require_admin()`.
10. Valide e normalize todos os dados recebidos do usuário.
11. Preserve pedidos, clientes, produtos e dados financeiros existentes.
12. Preserve as especificações personalizadas gravadas em cada item de pedido.
13. Não coloque credenciais, senhas ou dados sensíveis em código ou respostas.
14. Use `apply_patch` para alterações locais em arquivos.
15. Não use comandos destrutivos como reset de Git ou exclusões recursivas sem autorização explícita.

## Banco de dados e migrações

O controle oficial das migrações é feito pela tabela `schema_migrations` e pelo `MigrationRunner`.

Antes de alterar o banco:

```text
php cli/migrate.php status
```

Para aplicar migrações pendentes:

```text
php cli/migrate.php migrate
```

Para registrar um banco existente sem reaplicar suas estruturas:

```text
php cli/migrate.php baseline
```

Regras:

- Migrações devem usar o próximo número disponível.
- Não altere uma migração já aplicada.
- Não execute manualmente uma migração que já esteja registrada.
- Verifique checksum divergente antes de continuar.
- Prefira alterações aditivas e compatíveis com dados antigos.
- Migrações futuras devem ser criadas em `database/NNN_descricao.sql`.

## Segurança

- Nunca confie em valores vindos de `GET`, `POST`, arquivos ou AJAX.
- Use whitelist para status, formas de pagamento e filtros.
- Recalcule valores importantes no servidor.
- Não exponha mensagens com senha, DSN, credenciais ou caminhos sensíveis.
- Valide uploads por MIME real, tamanho e extensão permitida.
- Armazene arquivos privados fora da pasta pública quando possível.
- Preserve o bloqueio `storage/install.lock` após a instalação.
- Não reexecute o instalador em ambiente já instalado.

## Instalador

O instalador está disponível em `/install` somente para bancos novos.

- Verifique os requisitos antes da instalação.
- Configure o `.env` somente através do fluxo seguro do instalador.
- Execute migrações pelo `MigrationRunner`.
- Crie o administrador informado pelo cliente.
- Não mantenha o administrador demo em uma instalação personalizada.
- Após concluir, o instalador deve criar `storage/install.lock`.
- Nunca use o instalador para restaurar backups ou substituir dados de uma instalação existente.

## Validação obrigatória

Após alterações, execute as verificações adequadas ao risco:

```text
php -d xdebug.mode=off -l caminho/do/arquivo.php
php cli/migrate.php status
```

Quando aplicável, também valide:

- PHP lint em todos os arquivos alterados.
- Rotas HTTP pelo servidor local.
- Login e autorização administrativa.
- Formulários e proteção CSRF.
- Consultas AJAX.
- Geração e visualização de PDFs.
- Uploads e downloads.
- Fluxo de instalação em banco de teste.
- Fluxo completo do módulo alterado.
- Preservação dos dados existentes.

## Processo de entrega

Ao concluir uma alteração:

1. Informe o que foi implementado.
2. Liste migrações criadas ou informe que nenhuma foi necessária.
3. Liste os arquivos principais alterados.
4. Informe os testes executados e seus resultados.
5. Informe qualquer limitação ou ação manual necessária.
6. Não declare o módulo concluído sem validar o fluxo principal.

