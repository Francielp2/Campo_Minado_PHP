<?php
require_once '../models/GameModel.php'; // arquivo continua o mesmo nome

class JogoControle
{
    private $modelo;

    public function __construct()
    {
        $this->modelo = new JogoModelo();
    }

    public function tratarRequisicao()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['acao'])) {
                switch ($_POST['acao']) {
                    case 'novo_jogo':
                        $this->iniciarNovoJogo();
                        break;
                    case 'revelar_celula':
                        if (isset($_POST['linha']) && isset($_POST['coluna'])) {
                            $this->revelarCelula(intval($_POST['linha']), intval($_POST['coluna']));
                        }
                        break;
                    case 'marcar_celula':
                        if (isset($_POST['linha']) && isset($_POST['coluna'])) {
                            $this->marcarCelula(intval($_POST['linha']), intval($_POST['coluna']));
                        }
                        break;
                }
            }
        }

        // Verificar se o tempo expirou
        $this->modelo->verificarTempo();

        // Redirecionar de volta para a página principal
        header('Location: ../index.php');
        exit();
    }

    private function iniciarNovoJogo()
    {
        $nivel = $_POST['nivel'] ?? 'medio';
        $tempo = intval($_POST['tempo'] ?? 120);

        $this->modelo->novoJogo($nivel, $tempo);
    }

    private function revelarCelula($linha, $coluna)
    {
        $this->modelo->revelarCelula($linha, $coluna);
    }

    private function marcarCelula($linha, $coluna)
    {
        $this->modelo->marcarCelula($linha, $coluna);
    }

    public function getModelo()
    {
        return $this->modelo;
    }
}

// Instanciar e executar o controlador se o arquivo for chamado diretamente
if (basename(__FILE__) == basename($_SERVER['SCRIPT_NAME'])) {
    $controle = new JogoControle();
    $controle->tratarRequisicao();
}
