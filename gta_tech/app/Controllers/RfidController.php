<?php

namespace App\Controllers;

use App\Helpers\Helper;
use App\Models\Rfid;

class RfidController
{   
    // Armazena a instância do modelo RFID.
    private ?Rfid $model = null;

    // Cria o modelo RFID caso ainda não exista e retorna sua instância.
    private function model(): Rfid
    {
        return $this->model ??= new Rfid(db());
    }

    // Exibe o painel principal de monitoramento RFID.
    public function painel(): void
    {
        // Restringe o acesso ao painel aos administradores.
        Helper::exigirAdmin();

        // Busca a última leitura, as 15 leituras recentes e o status do leitor.
        $ultima   = $this->model()->ultimaLeitura();
        $leituras = $this->model()->ultimasLeituras(15);
        $status   = $this->model()->statusLeitor();
        $titulo   = 'Controle RFID';

        // Carrega a tela do painel RFID.
        require __DIR__ . '/../../views/rfid/painel.php';
    }

     // Gerencia o cadastro, vínculo, ativação e exclusão de TAGs RFID.
    public function tags(): void
    {
        // Restringe o gerenciamento de TAGs aos administradores.
        Helper::exigirAdmin();

        $mensagem = null;

        // Verifica se o formulário foi enviado por POST.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valida a proteção CSRF da requisição.
            Helper::csrfCheck();
            $acao = $_POST['acao'] ?? '';
            
            // Cadastra uma nova TAG.
            if ($acao === 'criar') {
                $mensagem = $this->model()->criarCartao(
                    (string) ($_POST['uid'] ?? ''),
                    (string) ($_POST['descricao'] ?? '')
                );

                // Verifica se foi informado um motorista para vincular à TAG.
                $motoristaId = (int) ($_POST['motorista_id'] ?? 0);
                if ($mensagem['ok'] && $motoristaId > 0) {
                    // Normaliza o UID para facilitar a comparação.
                    $uid = strtolower(trim((string) ($_POST['uid'] ?? '')));

                    // Localiza a TAG cadastrada para realizar o vínculo.
                    foreach ($this->model()->listarCartoes() as $c) {
                        if (strtolower($c['uid']) === $uid) {
                            $this->model()->vincularMotorista((int) $c['id'], $motoristaId);
                            $mensagem['msg'] = 'TAG ' . strtoupper($uid) . ' cadastrada e vinculada ao motorista.';
                            break;
                        }
                    }
                }
             // Vincula uma TAG existente a um motorista.
            } elseif ($acao === 'vincular') {
                $mensagem = $this->model()->vincularMotorista(
                    (int) ($_POST['cartao_id'] ?? 0),
                    (int) ($_POST['motorista_id'] ?? 0)
                );
            } elseif ($acao === 'alternar') {
                $mensagem = $this->model()->alternarCartao((int) ($_POST['cartao_id'] ?? 0));
            } elseif ($acao === 'excluir') {
                $mensagem = $this->model()->excluirCartao((int) ($_POST['cartao_id'] ?? 0));
            } elseif ($acao === 'vincular_ultima') {
                $mensagem = $this->vincularUltima();
            } else {
                $mensagem = ['ok' => false, 'msg' => 'Ação inválida.'];
            }
        }

        // Busca os dados atualizados de TAGs e motoristas para exibir na tela.
        $cartoes    = $this->model()->listarCartoes();
        $motoristas = $this->model()->listarMotoristas();
        $ultima     = $this->model()->ultimaLeitura();
        $titulo     = 'TAGs RFID';

        require __DIR__ . '/../../views/rfid/tags.php';
    }

    // Vincula a última TAG lida a um motorista selecionado.
    private function vincularUltima(): array
    {
        $uid         = strtolower(trim((string) ($_POST['uid'] ?? '')));
        $motoristaId = (int) ($_POST['motorista_id'] ?? 0);
        $descricao   = trim((string) ($_POST['descricao'] ?? ''));

        // Valida o UID da TAG, que deve conter apenas caracteres hexadecimais e ter entre 4 e 64 caracteres.
        if (!preg_match('/\A[0-9a-f]{4,64}\z/', $uid)) {
            return ['ok' => false, 'msg' => 'UID inválido.'];
        }

        // Verifica se um motorista foi selecionado para vincular à TAG.
        if ($motoristaId <= 0) {
            return ['ok' => false, 'msg' => 'Selecione um motorista.'];
        }
        // Busca a TAG pelo UID, ignorando maiúsculas e minúsculas.
        $cartao = null;
        // Se a TAG não existir, cria uma nova com o UID informado.
        foreach ($this->model()->listarCartoes() as $c) {
            if (strtolower($c['uid']) === $uid) {
                $cartao = $c;
                break;
            }
        }

        if (!$cartao) {
            // Cria a TAG se ela ainda não estiver cadastrada.
            $novo = $this->model()->criarCartao(
                $uid,
                $descricao !== '' ? $descricao : 'TAG ' . strtoupper($uid)
            );

            // Se a criação da TAG falhar, retorna o erro.
            if (!$novo['ok']) {
                return $novo;
            }

            // Após criar a TAG, busca novamente para obter o ID.
            foreach ($this->model()->listarCartoes() as $c) {
                if (strtolower($c['uid']) === $uid) {
                    $cartao = $c;
                    break;
                }
            }

            // Se ainda não encontrou a TAG cadastrada, retorna erro.
            if (!$cartao) {
                return ['ok' => false, 'msg' => 'Não foi possível localizar a TAG após cadastrar.'];
            }
        }
        
        // Vincula a TAG ao motorista selecionado.
        $res = $this->model()->vincularMotorista((int) $cartao['id'], $motoristaId);
       
        // Se a vinculação foi bem-sucedida, adiciona uma mensagem de sucesso.
        if ($res['ok']) {
            $res['msg'] = 'TAG ' . strtoupper($uid) . ' vinculada ao motorista.';
        }
        return $res;
    }

    // Processa a leitura de uma TAG RFID e retorna os dados correspondentes.
    public function api(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store');

        // A API do ESP32 exige um segredo compartilhado configurado no servidor.
        $seguranca = require BASE_PATH . '/config/security.php';
        $tokenEsperado = (string)($seguranca['rfid_api_token'] ?? '');
        $tokenRecebido = (string)($_SERVER['HTTP_X_RFID_TOKEN'] ?? '');

        if ($tokenEsperado === '') {
            http_response_code(503);
            exit('ERRO|API nao configurada|Contate o administrador|OFFLINE');
        }

        if ($tokenRecebido === '' || !hash_equals($tokenEsperado, $tokenRecebido)) {
            http_response_code(401);
            exit('ERRO|Nao autorizado|Token invalido|OFFLINE');
        }

        // Permite apenas requisições POST para esta API.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('ERRO|Metodo invalido|Use POST|OFFLINE');
        }

        // Verifica se o parâmetro tag_uid foi enviado na requisição.
        if (!isset($_POST['tag_uid'])) {
            http_response_code(400);
            exit('ERRO|Requisicao invalida|Use POST tag_uid|OFFLINE');
        }

        $dados = $this->model()->processarLeitura((string) $_POST['tag_uid']);

        // Se não houver dados, retorna erro.
        if ($dados['linhas'] === null) {
            http_response_code(400);
            exit('ERRO|UID invalido|Verifique a TAG|OFFLINE');
        }

        echo implode('|', $dados['linhas']);
    }

    // Retorna os dados em formato JSON para o painel de monitoramento RFID.
    public function ajax(): void
    {
        // Restringe o acesso ao painel aos administradores.
        Helper::exigirAdmin();
        header('Content-Type: application/json; charset=utf-8');

        // Retorna os dados em formato JSON para o painel de monitoramento RFID.
        echo json_encode([
            'ultima'   => $this->model()->ultimaLeitura(),
            'leituras' => $this->model()->ultimasLeituras(15),
            'status'   => $this->model()->statusLeitor(),
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}