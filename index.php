<?php
require_once 'models/GameModel.php';
require_once 'views/GameView.php';

$modelo = new JogoModelo();
$modelo->verificarTempo();

$visao = new JogoVisao($modelo);
$visao->renderizar();
