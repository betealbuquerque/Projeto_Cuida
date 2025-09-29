<?php
require_once '../auth/verifica_login.php';
require_once '../auth/verifica_troca_senha.php';
require_once '../includes/db.php';

// --- LÓGICA DE BUSCA DE DADOS (BACKEND) ---

// Lógica para determinar o usuário-alvo do dashboard
$usuario_alvo_id = $_SESSION['usuario_id']; // Por padrão, visualiza os próprios dados
$lista_usuarios_filtro = [];

// Se for admin ou coordenador, pode visualizar outros usuários
if ($_SESSION['nivel_acesso'] === 'admin' || $_SESSION['nivel_acesso'] === 'coordenador') {
    
    // Se um ID foi passado pelo URL, define como alvo
    if (isset($_GET['id_usuario']) && !empty($_GET['id_usuario'])) {
        $usuario_alvo_id = (int)$_GET['id_usuario'];
    }

    // Busca a lista de usuários para popular o filtro
    if ($_SESSION['nivel_acesso'] === 'admin') {
        // Admin vê todos
        $stmt_filtro = $pdo->query("SELECT id, nome FROM usuarios ORDER BY nome");
        $lista_usuarios_filtro = $stmt_filtro->fetchAll();
    } else { // Coordenador vê a si mesmo e sua equipe
        $stmt_filtro = $pdo->prepare("SELECT id, nome FROM usuarios WHERE id = :id_coord OR coordenador_id = :id_coord ORDER BY nome");
        $stmt_filtro->execute([':id_coord' => $_SESSION['usuario_id']]);
        $lista_usuarios_filtro = $stmt_filtro->fetchAll();
    }
}

// Busca o nome do usuário alvo para exibir no título
$stmt_nome = $pdo->prepare("SELECT nome FROM usuarios WHERE id = ?");
$stmt_nome->execute([$usuario_alvo_id]);
$usuario_alvo_nome = $stmt_nome->fetchColumn();


// 1. Define o período de análise (Mês/Ano)
$ano_selecionado = isset($_GET['ano']) ? (int)$_GET['ano'] : date('Y');
$mes_selecionado = isset($_GET['mes']) ? (int)$_GET['mes'] : date('m');

// 2. Cria objetos de data para o primeiro e último dia do mês selecionado
$primeiro_dia = new DateTime("$ano_selecionado-$mes_selecionado-01");
$ultimo_dia = new DateTime($primeiro_dia->format('Y-m-t 23:59:59'));

// Função auxiliar para formatar segundos em Horas:Minutos
function formatarSegundos($total_segundos) {
    if ($total_segundos <= 0) return '00:00';
    $horas = floor($total_segundos / 3600);
    $minutos = floor(($total_segundos % 3600) / 60);
    return sprintf('%02d:%02d', $horas, $minutos);
}

// 3. CALCULA O TOTAL DE HORAS NO MÊS SELECIONADO
$sql_mes = "SELECT SUM(TIMESTAMPDIFF(SECOND, data_hora_entrada, data_hora_saida)) as total 
            FROM registros_horas 
            WHERE usuario_id = ? AND data_hora_saida IS NOT NULL AND data_hora_entrada BETWEEN ? AND ?";
$stmt_mes = $pdo->prepare($sql_mes);
$stmt_mes->execute([$usuario_alvo_id, $primeiro_dia->format('Y-m-d H:i:s'), $ultimo_dia->format('Y-m-d H:i:s')]);
$total_mes_segundos = $stmt_mes->fetchColumn() ?? 0;
$total_horas_mes = formatarSegundos($total_mes_segundos);

// 4. CALCULA O TOTAL DE HORAS NA SEMANA ATUAL
$hoje = new DateTime();
$inicio_semana = (clone $hoje)->modify('monday this week')->format('Y-m-d 00:00:00');
$fim_semana = (clone $hoje)->modify('sunday this week')->format('Y-m-d 23:59:59');
$sql_semana = "SELECT SUM(TIMESTAMPDIFF(SECOND, data_hora_entrada, data_hora_saida)) as total 
               FROM registros_horas 
               WHERE usuario_id = ? AND data_hora_saida IS NOT NULL AND data_hora_entrada BETWEEN ? AND ?";
$stmt_semana = $pdo->prepare($sql_semana);
$stmt_semana->execute([$usuario_alvo_id, $inicio_semana, $fim_semana]);
$total_semana_segundos = $stmt_semana->fetchColumn() ?? 0;
$total_horas_semana = formatarSegundos($total_semana_segundos);

// 5. PREPARA OS DADOS PARA O GRÁFICO (Horas por dia no mês selecionado)
$sql_grafico = "SELECT 
                    DATE(data_hora_entrada) as dia, 
                    SUM(TIMESTAMPDIFF(SECOND, data_hora_entrada, data_hora_saida)) as segundos_dia 
                FROM registros_horas 
                WHERE usuario_id = ? AND data_hora_saida IS NOT NULL AND data_hora_entrada BETWEEN ? AND ?
                GROUP BY DATE(data_hora_entrada)
                ORDER BY dia";
$stmt_grafico = $pdo->prepare($sql_grafico);
$stmt_grafico->execute([$usuario_alvo_id, $primeiro_dia->format('Y-m-d H:i:s'), $ultimo_dia->format('Y-m-d H:i:s')]);
$dados_grafico = $stmt_grafico->fetchAll(PDO::FETCH_KEY_PAIR);

$chart_labels = [];
$chart_data = [];
$periodo = new DatePeriod($primeiro_dia, new DateInterval('P1D'), (clone $ultimo_dia)->modify('+1 day'));
foreach ($periodo as $dia) {
    $dia_str = $dia->format('Y-m-d');
    $dia_label = $dia->format('d/m');
    $chart_labels[] = $dia_label;
    $segundos = $dados_grafico[$dia_str] ?? 0;
    $chart_data[] = round($segundos / 3600, 2);
}

// 6. BUSCA OS REGISTROS DETALHADOS DO MÊS
$sql_registros = "SELECT * FROM registros_horas WHERE usuario_id = ? AND data_hora_entrada BETWEEN ? AND ? ORDER BY data_hora_entrada DESC";
$stmt_registros = $pdo->prepare($sql_registros);
$stmt_registros->execute([$usuario_alvo_id, $primeiro_dia->format('Y-m-d H:i:s'), $ultimo_dia->format('Y-m-d H:i:s')]);
$registros_detalhados = $stmt_registros->fetchAll();


require_once '../includes/header.php';
?>

<!-- --- ESTRUTURA DA PÁGINA (FRONTEND) --- -->

<div class="container-fluid">
    <h2 class="mb-4">Dashboard de Horas: <span class="text-primary"><?php echo htmlspecialchars($usuario_alvo_nome); ?></span></h2>
    
    <?php if ($_SESSION['nivel_acesso'] === 'admin' || $_SESSION['nivel_acesso'] === 'coordenador'): ?>
    <div class="card mb-4">
        <div class="card-body">
            <form class="row g-3 align-items-center">
                <div class="col-12">
                    <label for="id_usuario" class="form-label">Selecione um colaborador para ver o seu dashboard:</label>
                    <select name="id_usuario" id="id_usuario" class="form-select" onchange="this.form.submit()">
                        <?php foreach ($lista_usuarios_filtro as $usuario_filtro): ?>
                            <option value="<?php echo $usuario_filtro['id']; ?>" <?php if ($usuario_filtro['id'] == $usuario_alvo_id) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($usuario_filtro['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>


    <div class="card mb-4">
        <div class="card-body">
            <form class="row g-3 align-items-end">
                <input type="hidden" name="id_usuario" value="<?php echo $usuario_alvo_id; ?>">
                <div class="col-12 col-sm-auto">
                    <label for="mes" class="form-label">Mês:</label>
                    <select name="mes" id="mes" class="form-select">
                        <?php
                        $meses_pt = [1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'];
                        foreach ($meses_pt as $num => $nome):
                        ?>
                            <option value="<?php echo $num; ?>" <?php if($num == $mes_selecionado) echo 'selected'; ?>><?php echo $nome; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-auto">
                    <label for="ano" class="form-label">Ano:</label>
                    <select name="ano" id="ano" class="form-select">
                        <?php for ($y=date('Y'); $y>=date('Y')-5; $y--): ?>
                            <option value="<?php echo $y; ?>" <?php if($y == $ano_selecionado) echo 'selected'; ?>><?php echo $y; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-auto">
                    <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card text-center h-100">
                <div class="card-body">
                    <h5 class="card-title">Horas Trabalhadas no Mês</h5>
                    <p class="card-text fs-1 fw-bold"><?php echo $total_horas_mes; ?></p>
                    <small class="text-muted"><?php echo htmlspecialchars($meses_pt[$mes_selecionado] . ' de ' . $ano_selecionado); ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card text-center h-100">
                <div class="card-body">
                    <h5 class="card-title">Horas Trabalhadas na Semana Atual</h5>
                    <p class="card-text fs-1 fw-bold"><?php echo $total_horas_semana; ?></p>
                    <small class="text-muted">De <?php echo date('d/m', strtotime($inicio_semana)); ?> a <?php echo date('d/m', strtotime($fim_semana)); ?></small>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">Consolidação Diária de Horas (<?php echo htmlspecialchars($meses_pt[$mes_selecionado] . ' de ' . $ano_selecionado); ?>)</div>
        <div class="card-body"><canvas id="graficoHoras"></canvas></div>
    </div>

    <!-- Tabela de Registros Detalhados com a nova coluna de Localização -->
    <div class="card">
        <div class="card-header">Registros Detalhados do Mês</div>
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead>
                    <tr>
                        <th>Entrada</th>
                        <th>Saída</th>
                        <th>Total</th>
                        <th>Localização da Entrada</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registros_detalhados)): ?>
                        <tr><td colspan="4" class="text-center">Nenhum registro encontrado para este período.</td></tr>
                    <?php else: ?>
                        <?php foreach($registros_detalhados as $reg): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($reg['data_hora_entrada'])); ?></td>
                            <td><?php echo $reg['data_hora_saida'] ? date('d/m/Y H:i', strtotime($reg['data_hora_saida'])) : '<span class="badge bg-success">Em andamento</span>'; ?></td>
                            <td><strong><?php echo $reg['data_hora_saida'] ? formatarSegundos(strtotime($reg['data_hora_saida']) - strtotime($reg['data_hora_entrada'])) : '-'; ?></strong></td>
                            <td>
                                <?php if (!empty($reg['latitude']) && !empty($reg['longitude'])): ?>
                                    <a href="https://www.openstreetmap.org/?mlat=<?php echo $reg['latitude']; ?>&mlon=<?php echo $reg['longitude']; ?>#map=18/<?php echo $reg['latitude']; ?>/<?php echo $reg['longitude']; ?>" target="_blank" class="btn btn-outline-info btn-sm">
                                        Ver no Mapa
                                    </a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('graficoHoras').getContext('2d');
    const labels = <?php echo json_encode($chart_labels); ?>;
    const data = <?php echo json_encode($chart_data); ?>;
    const myChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Horas Trabalhadas',
                data: data,
                backgroundColor: 'rgba(0, 123, 255, 0.6)',
                borderColor: 'rgba(0, 123, 255, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {y: {beginAtZero: true, title: {display: true, text: 'Horas (em decimal)'}}},
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) { label += ': '; }
                            if (context.parsed.y !== null) { label += context.parsed.y.toFixed(2).replace('.', ',') + ' horas'; }
                            return label;
                        }
                    }
                }
            }
        }
    });
});
</script>