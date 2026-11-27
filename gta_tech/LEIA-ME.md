# GTA TECH — Notas de Transporte Animal

Projeto PHP com estrutura MVC, banco MySQL, geração de PDF e integração RFID/ESP32.

## 1. Executar localmente no Windows com Laragon

1. Extraia a pasta `gta_tech` em `C:\laragon\www\gta_tech`.
2. Abra o Laragon e inicie **Apache** e **MySQL**.
3. No Laragon, abra `Menu > PHP > Extensions` e confirme que `pdo_mysql` está habilitada. Reinicie o Apache se alterar extensões.
4. Abra `http://localhost/phpmyadmin/`.
5. Importe o arquivo `database/database.sql`. Ele cria o banco `notas_animais` e as tabelas do sistema.
6. Abra `config/local.php` e confira host, banco, usuário e senha. O padrão deste pacote é `127.0.0.1`, banco `notas_animais`, usuário `root` e senha vazia (padrão comum do Laragon).
7. Se o banco estiver vazio e ainda não houver administrador, abra o Terminal do Laragon, entre na pasta do projeto e execute `php scripts/criar_admin_local.php`. O script cria o primeiro administrador somente pelo terminal e não altera nada se já existir um administrador.
8. Acesse **http://localhost/gta_tech/** e entre com o e-mail e a senha cadastrados no passo anterior.

O arquivo raiz `.htaccess` encaminha as requisições para `public/`. Portanto, não é necessário digitar `/public` na URL. O Apache do Laragon precisa ter `mod_rewrite` e `AllowOverride All` habilitados (configuração padrão nas instalações usuais do Laragon).

### Se o nome da pasta for diferente

A URL usa o nome da pasta dentro de `C:\laragon\www`. Por exemplo, `C:\laragon\www\projeto_gta` será `http://localhost/projeto_gta/`. Nesse caso, ajuste também o trecho `/gta_tech/` de `SERVER_URL` no firmware para `/projeto_gta/`.

### Extensões PHP

Habilite pelo menos `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` e `gd` no PHP do Laragon. A extensão `pdo_mysql` é necessária para conectar ao MySQL; sem ela, a aplicação não consegue iniciar as consultas ao banco.

## 2. Configuração do banco local

O arquivo `config/database.php` usa esta ordem:

1. Variáveis de ambiente `NOTAS_DB_HOST`, `NOTAS_DB_NAME`, `NOTAS_DB_USER` e `NOTAS_DB_PASS`.
2. Valores de `config/local.php`.
3. Padrões locais: host `127.0.0.1`, banco `notas_animais`, usuário `root` e senha vazia.

`config/local.php` é uma configuração privada desta instalação e está no `.gitignore`. Não compartilhe esse arquivo. Se o seu MySQL tiver senha, preencha o campo `pass` nele.

Os arquivos SQL (`database/database.sql` e migrações) foram mantidos sem alterações nesta adaptação local, inclusive a vulnerabilidade intencional de banco de dados solicitada anteriormente.

## 3. Integração RFID / ESP32

**Importante:** o ESP32 não pode usar `localhost`, porque esse endereço apontaria para o próprio ESP32. Ele precisa acessar o IP local do computador que está executando o Laragon.

1. Deixe o computador e o ESP32 conectados à mesma rede Wi-Fi.
2. No Windows, abra o Prompt de Comando e execute `ipconfig`.
3. Localize o endereço IPv4 do adaptador Wi-Fi (por exemplo, `192.168.0.100`).
4. Edite `firmware/esp32_rfid.ino` e substitua `192.168.0.100` na constante `SERVER_URL` pelo IPv4 real do computador.
5. Copie `firmware/secrets.example.h` para `firmware/secrets.h`.
6. No arquivo `firmware/secrets.h`, preencha `WIFI_NETWORK` e `WIFI_PASSWORD` com os dados da sua rede.
7. Copie o valor `rfid_api_token` de `config/local.php` para `RFID_API_TOKEN` em `firmware/secrets.h`. Os dois valores precisam ser idênticos.
8. Grave o firmware no ESP32.

O endereço esperado do endpoint local é `http://IP_DO_PC/gta_tech/api_rfid.php`. A porta 80 do Apache precisa estar acessível na rede local. Caso o Firewall do Windows solicite permissão para o Apache, permita o acesso na rede privada. Não exponha esta API diretamente à internet: o ambiente local usa HTTP e o token pode ser observado por quem monitora a rede.

## 4. Recuperação de senha em localhost

No ambiente local, `config/local.php` habilita a apresentação do link de redefinição na tela, mas o controlador só mostra esse link quando a solicitação vem de `127.0.0.1` ou `::1`. Isso permite testar a recuperação sem configurar SMTP. Para enviar e-mails reais, configure SMTP em `config/mail.php` ou pelas variáveis de ambiente e instale PHPMailer.

## 5. Instalação como aplicativo (PWA)

O service worker funciona em `localhost` sem HTTPS. Acesse o sistema pelo Chrome/Edge e use a opção de instalação do navegador quando ela estiver disponível.

## 6. Pastas e segurança

- `public/`: único diretório de arquivos destinados ao navegador.
- `app/`, `config/`, `database/`, `firmware/`, `scripts/`, `storage/`, `vendor/` e `views/`: pastas privadas, bloqueadas para acesso HTTP direto.
- `storage/logs/`: destino de logs da aplicação.
- `config/local.php` e `firmware/secrets.h`: configurações locais/segredos, não compartilhar.

Para abrir os endereços locais e o phpMyAdmin rapidamente, use `instalar_local.bat` depois de iniciar Apache e MySQL no Laragon.

## 7. Limites da adaptação

A configuração do projeto foi direcionada para `http://localhost/gta_tech/`. O funcionamento do PHP depende das extensões PHP habilitadas e de o banco `notas_animais` ter sido importado. A comunicação real com ESP32 depende de ajustar o IP do PC e gravar o firmware com os dados da sua rede. Essas etapas exigem o ambiente local e o hardware do usuário.
