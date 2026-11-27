# GTA_TECH

# 🚛 GTA Tech — Sistema de Gestão de Transporte e Controle RFID

Sistema web desenvolvido para controle e emissão de Guias/Notas de Transporte, gerenciamento de produtores, motoristas, destinatários e rastreamento automatizado via leitura de tags **RFID (ESP32)**, com suporte a geração de comprovantes em **PDF** e funcionamento como **PWA (Progressive Web App)**.

---

## ✨ Funcionalidades Principais

* **Gestão de Cadastros:** Controle completo de Produtores, Motoristas, Destinatários e Usuários do sistema.
* **Emissão de Notas / Guias:** Criação, visualização, listagem e exportação de documentos em PDF (`Dompdf`).
* **Integração IoT / RFID:** Painel de monitoramento em tempo real e gerenciamento de tags RFID comunicando via API (`api_rfid.php`) com microcontrolador **ESP32**.
* **Autenticação e Segurança:** Login com recuperação e redefinição de senha via e-mail, controle de permissões e proteção de diretórios via `.htaccess`.
* **PWA (Aplicativo Instalável):** Suporte a `manifest.webmanifest`, `sw.js` (Service Worker) e página `offline.html` para acesso rápido em dispositivos móveis.

---

## 🛠️ Tecnologias Utilizadas

* **Back-end:** PHP (Arquitetura MVC), Composer
* **Front-end:** HTML5, CSS3, JavaScript (PWA)
* **Banco de Dados:** MySQL / MariaDB
* **Bibliotecas:** `dompdf/dompdf` (geração de PDF)
* **Hardware / Firmware:** ESP32 + Leitor RFID (`esp32_rfid.ino`)
* **Servidor Local Recomendado:** Laragon / Apache

---

## 📂 Estrutura do Projeto

```text
gta_tech/
├── apache/         # Configurações de VirtualHost do Apache
├── app/            # Controllers, Models e Helpers (Arquitetura MVC)
├── config/         # Configurações de rotas, banco, e-mail e segurança
├── database/       # Scripts SQL de criação e atualização do banco
├── firmware/       # Código-fonte do ESP32 (C++/Arduino) para leitura RFID
├── public/         # Ponto de entrada (index.php), API RFID, assets e PWA
├── scripts/        # Scripts auxiliares (ex: criação de admin local)
├── storage/        # Logs do sistema
└── views/          # Telas e layouts da aplicação
