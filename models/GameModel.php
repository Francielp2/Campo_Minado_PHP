<?php
session_start(); //Função de iniciar as sessões.

class JogoModelo //Estrutura de criação de objetos.
{
    //Atributos privados da class
    private $linhas = 10;
    private $colunas = 10;
    private $totalCelulas;
    private $quantidadeBombas = 0;
    private $tempoJogo = 0;
    private $tabuleiro = [];
    private $reveladas = [];
    private $marcadas = [];
    private $qtdBandeiras = 0;
    private $jogoIniciado = false;
    private $jogoEncerrado = false;
    private $resultado = '';
    private $tempoInicio = 0;

    //Função construtora do objeto.
    public function __construct()
    {
        $this->totalCelulas = $this->linhas * $this->colunas;
        $this->inicializarJogo();
    } //Fim da função construtora.

    //Função de iniciar jogo que será chamada assim que o objeto for criado.
    private function inicializarJogo()
    {
        if (!isset($_SESSION['jogo_iniciado'])) {
            $_SESSION['linhas'] = $this->linhas;
            $_SESSION['colunas'] = $this->colunas;
            $_SESSION['total_celulas'] = $this->totalCelulas;
            $_SESSION['qtd_bombas'] = $this->quantidadeBombas;
            $_SESSION['tempo_jogo'] = $this->tempoJogo;
            $_SESSION['jogo_iniciado'] = true;
            $_SESSION['reveladas'] = $this->reveladas;;
            $_SESSION['marcadas'] = $this->marcadas;;
            $_SESSION['qtd_bandeiras'] = $this->qtdBandeiras;;
            $_SESSION['jogo_comecou'] = false;
            $_SESSION['jogo_encerrado'] = false;
        }

        $this->carregarSessao(); //Chama a função carregar sessão que vai ser declarada posteriomente como privada na class atual.

        //Se o tabuleiro não existe cria um.
        if (!isset($_SESSION['tabuleiro']) || empty($_SESSION['tabuleiro'])) {
            $this->gerarTabuleiro();
        }
    } //Fim da função iniciar jogo.

    private function carregarSessao()
    {
        $this->linhas = $_SESSION['linhas'];
        $this->colunas = $_SESSION['colunas'];
        $this->totalCelulas = $_SESSION['total_celulas'];
        $this->quantidadeBombas = $_SESSION['qtd_bombas'];
        $this->tempoJogo = $_SESSION['tempo_jogo'];
        $this->reveladas = $_SESSION['reveladas'];
        $this->marcadas = $_SESSION['marcadas'];
        $this->qtdBandeiras = $_SESSION['qtd_bandeiras'];
        $this->jogoIniciado = $_SESSION['jogo_comecou'];
        $this->jogoEncerrado = $_SESSION['jogo_encerrado'];
        $this->tabuleiro = $_SESSION['tabuleiro'] ?? [];
        $this->tempoInicio = $_SESSION['tempo_inicio'] ?? 0;
        $this->resultado = $_SESSION['resultado'] ?? '';
    } //Fim da função de carregar sessão.

    private function salvarSessao()
    {
        $_SESSION['qtd_bombas'] = $this->quantidadeBombas;
        $_SESSION['tempo_jogo'] = $this->tempoJogo;
        $_SESSION['reveladas'] = $this->reveladas;
        $_SESSION['marcadas'] = $this->marcadas;
        $_SESSION['qtd_bandeiras'] = $this->qtdBandeiras;
        $_SESSION['jogo_comecou'] = $this->jogoIniciado;
        $_SESSION['jogo_encerrado'] = $this->jogoEncerrado;
        $_SESSION['tabuleiro'] = $this->tabuleiro;
        $_SESSION['tempo_inicio'] = $this->tempoInicio;
        $_SESSION['resultado'] = $this->resultado;
        $_SESSION['resultado'] = $this->resultado;
    } //Fim da função salvarsessão

    public function novoJogo($nivel, $tempo)
    {
        $this->tempoJogo = max(1, intval($tempo)); //Pega o tempo defido pelo usuário e fornecido na função

        //Trata o nível fornecido na função
        switch ($nivel) {
            case 'facil':
                $this->quantidadeBombas = rand(10, 15);
                break;
            case 'medio':
                $this->quantidadeBombas = rand(15, 20);
                break;
            case 'dificil':
                $this->quantidadeBombas = rand(20, 30);
                break;
        }

        //Garante que não tenhamos mais bombas do que celulas.
        if ($this->quantidadeBombas >= $this->totalCelulas) {
            $this->quantidadeBombas = $this->totalCelulas - 1;
        }

        //Declara valores necessários
        $this->qtdBandeiras = 0;
        $this->jogoIniciado = false;
        $this->jogoEncerrado = false;
        $this->tabuleiro = [];
        $this->reveladas = [];
        $this->marcadas = [];
        $this->resultado = '';

        $this->gerarTabuleiro(); //Gera um novo tabuleiro
        $this->salvarSessao(); //salva a sessão para proteger do refresh.
    } //fim da função novo jogo

    private function gerarTabuleiro()
    {
        $this->tabuleiro = array_fill(0, $this->linhas, array_fill(0, $this->colunas, 0)); //gera uma matriz linhas por colunas.

        $colocadas = 0; //Bombas colocadas é zerado.

        //coloca o número de bombas sorteadas nas coordenadas sorteadas.
        while ($colocadas < $this->quantidadeBombas) {
            $l = rand(0, $this->linhas - 1);
            $c = rand(0, $this->colunas - 1);
            if ($this->tabuleiro[$l][$c] !== 'B') {
                $this->tabuleiro[$l][$c] = 'B';
                $colocadas++;
            }
        }

        //Verificar válidar as coordenadas e mapeia as bombas na vizinhança.
        for ($l = 0; $l < $this->linhas; $l++) {
            for ($c = 0; $c < $this->colunas; $c++) {
                if ($this->tabuleiro[$l][$c] === 'B') continue;
                $contador = 0;
                for ($dl = -1; $dl <= 1; $dl++) {
                    for ($dc = -1; $dc <= 1; $dc++) {
                        $nl = $l + $dl;
                        $nc = $c + $dc;
                        if ($nl >= 0 && $nl < $this->linhas && $nc >= 0 && $nc < $this->colunas && $this->tabuleiro[$nl][$nc] === 'B') {
                            $contador++;
                        }
                    }
                }
                $this->tabuleiro[$l][$c] = $contador;
            }
        }
    } //Fim da função gerar tabuleiro

    public function revelarCelula($linha, $coluna)
    {
        if ($this->jogoEncerrado) return false; //verifica se o jogo já terminou.

        $chave = $linha . ',' . $coluna; //cria uma chave uníca que tem os dois valores de coordenadas
        if (in_array($chave, $this->reveladas) || in_array($chave, $this->marcadas)) return false; //verifica se marcamos a célula ou se já está aberta.

        //verifica se o jogo já começou, se não começa e pega o tempo inicial
        if (!$this->jogoIniciado) {
            $this->jogoIniciado = true;
            $this->tempoInicio = time();
        }

        $this->reveladas[] = $chave; //Deixa a coordenada da celula aberta no array de celulas reveladas
        $valor = $this->tabuleiro[$linha][$coluna]; //pega o valor do tabuleiro naquela posição revelada

        //se o valor da celula for bomba o jogo acaba e manda mensagem de derrota, se não, chama a função de abrir a vizinhança
        if ($valor === 'B') {
            $this->jogoEncerrado = true;
            $this->resultado = 'Fim de jogo 💥';
        } else {
            if ($valor === 0) {
                $this->revelarAdjacentes($linha, $coluna);
            }
        }

        $this->verificarVitoria();//chama a função que verifica se aquela celula dá a vitória
        $this->salvarSessao();//salva a sessão
        return true;
    }//Fim da função revelarcelula

    private function revelarAdjacentes($linha, $coluna)
    {
        for ($dl = -1; $dl <= 1; $dl++) {
            for ($dc = -1; $dc <= 1; $dc++) {
                $nl = $linha + $dl;
                $nc = $coluna + $dc;
                if ($nl >= 0 && $nl < $this->linhas && $nc >= 0 && $nc < $this->colunas) {
                    $chave = $nl . ',' . $nc;
                    if (!in_array($chave, $this->reveladas) && !in_array($chave, $this->marcadas)) {
                        $this->revelarCelula($nl, $nc);
                    }
                }
            }
        }
    }//fim da função revelar adjacentes

    public function marcarCelula($linha, $coluna)
    {
        if ($this->jogoEncerrado || !$this->jogoIniciado) return false;

        $chave = $linha . ',' . $coluna;
        if (in_array($chave, $this->reveladas)) return false;

        if (in_array($chave, $this->marcadas)) {
            $this->marcadas = array_values(array_diff($this->marcadas, [$chave]));
            $this->qtdBandeiras--;
        } else {
            $this->marcadas[] = $chave;
            $this->qtdBandeiras++;
        }

        $this->salvarSessao();
        return true;
    }//fim da função marcar celulas

    private function verificarVitoria()
    {
        $seguras = $this->totalCelulas - $this->quantidadeBombas;

        if (count($this->reveladas) === $seguras) {
            $this->jogoEncerrado = true;
            $this->resultado = 'Parabéns! Você venceu 🎉';
        }
    }//fim da função verificar vitória

    public function verificarTempo()
    {
        if ($this->jogoIniciado && !$this->jogoEncerrado) {
            $tempoDecorrido = time() - $this->tempoInicio;
            if ($tempoDecorrido >= $this->tempoJogo) {
                $this->jogoEncerrado = true;
                $this->resultado = 'Tempo esgotado ⏰';
                $this->salvarSessao();
                return true;
            }
        }
        return false;
    }//fim da função verificar tempo

    public function getTempoRestante()
    {
        if ($this->jogoIniciado && !$this->jogoEncerrado) {
            $tempoDecorrido = time() - $this->tempoInicio;
            return max(0, $this->tempoJogo - $tempoDecorrido);
        }
        return $this->tempoJogo;
    }//fim da função de pegar o tempo restante

    // Getters
    public function getLinhas()
    {
        return $this->linhas;
    }
    public function getColunas()
    {
        return $this->colunas;
    }
    public function getTabuleiro()
    {
        return $this->tabuleiro;
    }
    public function getReveladas()
    {
        return $this->reveladas;
    }
    public function getMarcadas()
    {
        return $this->marcadas;
    }
    public function getQtdBandeiras()
    {
        return $this->qtdBandeiras;
    }
    public function getQtdBombas()
    {
        return $this->quantidadeBombas;
    }
    public function jogoIniciado()
    {
        return $this->jogoIniciado;
    }
    public function jogoEncerrado()
    {
        return $this->jogoEncerrado;
    }
    public function getResultado()
    {
        return $this->resultado;
    }
}
