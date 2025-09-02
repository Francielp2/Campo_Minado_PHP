<?php
class JogoVisao
{
    private $modelo;

    public function __construct($modelo)
    {
        $this->modelo = $modelo;
    }

    public function renderizar()
    {
        $this->cabecalho();
        $this->configuracoes();
        $this->painelSuperior();
        $this->tabuleiro();
        $this->sobreposicao();
        $this->scripts();
    }

    private function cabecalho()
    {
?>
        <!DOCTYPE html>
        <html lang="pt-br">

        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Campo Minado</title>
            <link rel="icon" type="image/x-icon" href="assets/favicon.ico">
            <link rel="stylesheet" href="assets/css/style.css">
        </head>

        <body>
            <h1>Campo Minado</h1>
        <?php
    }

    private function configuracoes()
    {
        ?>
            <div class="container-jogo">
                <div class="config-jogo">
                    <form method="POST" action="controllers/GameController.php">
                        <input type="hidden" name="acao" value="novo_jogo">
                        <label>Nível:
                            <select name="nivel">
                                <option value="facil">Fácil (≤15 bombas)</option>
                                <option value="medio" selected>Médio (15-20 bombas)</option>
                                <option value="dificil">Difícil (20-30 bombas)</option>
                            </select>
                        </label>
                        <label>Tempo (s):
                            <input type="number" name="tempo" value="120" min="1" max="9999">
                        </label>
                        <button type="submit">Iniciar Jogo</button>
                    </form>
                </div>
            <?php
        }

        private function painelSuperior()
        {
            ?>
                <div class="cabecalho-jogo">
                    <div class="painel-estatisticas">
                        <div class="estatistica">
                            <span class="icone-bomba">🚩</span>
                            <span id="bandeiras"><?php echo $this->modelo->getQtdBandeiras(); ?></span>/<span id="total-bombas"><?php echo $this->modelo->getQtdBombas(); ?></span>
                        </div>
                        <div class="estatistica">
                            <div class="icone-tempo">⏱</div>
                            <span id="tempo"><?php echo $this->modelo->getTempoRestante(); ?></span>
                        </div>
                    </div>
                </div>
            <?php
        }

        private function tabuleiro()
        {
            $linhas = $this->modelo->getLinhas();
            $colunas = $this->modelo->getColunas();
            $tabuleiro = $this->modelo->getTabuleiro();
            $reveladas = $this->modelo->getReveladas();
            $marcadas = $this->modelo->getMarcadas();
            ?>
                <div id="tabuleiro">
                    <?php
                    for ($l = 0; $l < $linhas; $l++) {
                        for ($c = 0; $c < $colunas; $c++) {
                            $chave = $l . ',' . $c;
                            $revelada = in_array($chave, $reveladas);
                            $marcada = in_array($chave, $marcadas);
                            $valor = $tabuleiro[$l][$c];

                            $classes = 'celula';
                            $conteudo = '';

                            if ($marcada) {
                                $classes .= ' marcada';
                                $conteudo = '🚩';
                            } elseif ($revelada) {
                                $classes .= ' revelada';
                                if ($valor === 'B') {
                                    $classes .= ' bomba';
                                    $conteudo = '💣';
                                } elseif ($valor === 0) {
                                    $conteudo = '';
                                } else {
                                    $classes .= ' numero-' . $valor;
                                    $conteudo = $valor;
                                }
                            }

                            if ($this->modelo->jogoEncerrado() && $valor === 'B' && !$revelada && !$marcada) {
                                $classes .= ' revelada bomba';
                                $conteudo = '💣';
                            }

                            echo '<div class="' . $classes . '" data-linha="' . $l . '" data-coluna="' . $c . '">' . $conteudo . '</div>';
                        }
                    }
                    ?>
                </div>
            </div>
            <?php
        }

        private function sobreposicao()
        {
            if ($this->modelo->jogoEncerrado()) {
            ?>
                <div id="sobreposicao">
                    <div id="overlay-texto"><?php echo $this->modelo->getResultado(); ?></div>
                    <form method="POST" action="controllers/GameController.php" style="display: inline;">
                        <input type="hidden" name="acao" value="novo_jogo">
                        <input type="hidden" name="nivel" value="medio">
                        <input type="hidden" name="tempo" value="120">
                        <button type="submit">Novo Jogo</button>
                    </form>
                </div>
            <?php
            }
        }

        private function scripts()
        {
            ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const container = document.getElementById('tabuleiro');

                    container.addEventListener('click', function(e) {
                        if (e.target.classList.contains('celula') && !e.target.classList.contains('revelada') && !e.target.classList.contains('marcada')) {
                            const linha = e.target.dataset.linha;
                            const coluna = e.target.dataset.coluna;

                            const form = document.createElement('form');
                            form.method = 'POST';
                            form.action = 'controllers/GameController.php';
                            form.innerHTML = `
                                <input type="hidden" name="acao" value="revelar_celula">
                                <input type="hidden" name="linha" value="${linha}">
                                <input type="hidden" name="coluna" value="${coluna}">
                            `;
                            document.body.appendChild(form);
                            form.submit();
                        }
                    });

                    container.addEventListener('contextmenu', function(e) {
                        e.preventDefault();
                        if (e.target.classList.contains('celula') && !e.target.classList.contains('revelada')) {
                            const linha = e.target.dataset.linha;
                            const coluna = e.target.dataset.coluna;

                            const form = document.createElement('form');
                            form.method = 'POST';
                            form.action = 'controllers/GameController.php';
                            form.innerHTML = `
                                <input type="hidden" name="acao" value="marcar_celula">
                                <input type="hidden" name="linha" value="${linha}">
                                <input type="hidden" name="coluna" value="${coluna}">
                            `;
                            document.body.appendChild(form);
                            form.submit();
                        }
                    });

                    <?php if ($this->modelo->jogoIniciado() && !$this->modelo->jogoEncerrado()): ?>
                        let atualizar = setTimeout(function() {
                            atualizarTimer();
                        }, 1000);

                        function atualizarTimer() {
                            const tempoEl = document.getElementById('tempo');
                            if (tempoEl) {
                                let atual = parseInt(tempoEl.textContent);
                                if (atual > 0) {
                                    atual--;
                                    tempoEl.textContent = atual;

                                    if (atual <= 0) {
                                        location.reload();
                                    } else {
                                        atualizar = setTimeout(atualizarTimer, 1000);
                                    }
                                }
                            }
                        }
                    <?php endif; ?>
                });
            </script>
        </body>

        </html>
<?php
        }
    }
?>
