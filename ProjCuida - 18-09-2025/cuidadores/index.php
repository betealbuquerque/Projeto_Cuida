<?php
require_once '../auth/verifica_login.php';
require_once '../auth/verifica_troca_senha.php';
require_once '../includes/db.php';

/**
 * Função para calcular o total de horas trabalhadas por um usuário no mês atual.
 */
function calcularHorasMensais($usuario_id, $pdo)
{
    $primeiro_dia = date('Y-m-01 00:00:00');
    $ultimo_dia = date('Y-m-t 23:59:59');
    $sql = "SELECT SUM(TIMESTAMPDIFF(SECOND, data_hora_entrada, data_hora_saida)) as total_segundos 
            FROM registros_horas 
            WHERE usuario_id = ? 
            AND data_hora_saida IS NOT NULL 
            AND data_hora_entrada BETWEEN ? AND ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$usuario_id, $primeiro_dia, $ultimo_dia]);
    $resultado = $stmt->fetch();

    $total_segundos = $resultado['total_segundos'] ?? 0;

    if ($total_segundos <= 0) {
        return '00:00:00';
    }

    $horas = floor($total_segundos / 3600);
    $minutos = floor(($total_segundos % 3600) / 60);
    $segundos = $total_segundos % 60;

    return sprintf('%02d:%02d:%02d', $horas, $minutos, $segundos);
}

require_once '../includes/header.php';
?>

<div id="status-message-container"></div>

<?php
/********************************************************************************
 * VISÃO DO ADMINISTRADOR
 ********************************************************************************/
if ($_SESSION['nivel_acesso'] === 'admin'):
    // (O código do admin permanece o mesmo)
    $stmt = $pdo->query("SELECT * FROM usuarios ORDER BY nome");
    $todos_usuarios = $stmt->fetchAll();
?>
    <h2 class="mb-3">Painel do Administrador</h2>
    <p class="lead mb-4">Bem-vindo, <?php echo htmlspecialchars($_SESSION['usuario_nome']); ?>!</p>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>Gerenciamento Geral de Usuários</h3>
        <a href="adicionar.php" class="btn btn-success">Adicionar Novo Usuário</a>
    </div>

    <table class="table table-hover table-striped table-responsive-stack">
        <thead class="table-dark">
            <tr>
                <th>Nome</th>
                <th>Email</th>
                <th>Nível</th>
                <th>Status</th>
                <th>Horas Mês</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($todos_usuarios as $usuario): ?>
                <tr>
                    <td data-label="Nome"><?php echo htmlspecialchars($usuario['nome']); ?></td>
                    <td data-label="Email"><?php echo htmlspecialchars($usuario['email']); ?></td>
                    <td data-label="Nível">
                        <?php echo ucfirst(htmlspecialchars($usuario['nivel_acesso'])); ?>
                    </td>   
                    <td data-label="Status"><span class="badge bg-<?php echo $usuario['ativo'] ? 'success' : 'secondary'; ?>"><?php echo $usuario['ativo'] ? 'Ativo' : 'Inativo'; ?></span></td>
                    <td data-label="Horas Mês"><?php echo calcularHorasMensais($usuario['id'], $pdo); ?></td>
                    <td data-label="Ações">
                        <div>
                            <a href="editar.php?id=<?php echo $usuario['id']; ?>" class="btn btn-primary btn-sm me-1">Editar</a>
                            <?php if ($usuario['id'] != $_SESSION['usuario_id']): ?>
                                <a href="excluir.php?id=<?php echo $usuario['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Tem certeza?');">Excluir</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

<?php
    /********************************************************************************
     * VISÃO DO COORDENADOR (COM O NOVO FILTRO)
     ********************************************************************************/
elseif ($_SESSION['nivel_acesso'] === 'coordenador'):
    // Pega o termo de busca do URL
    $termo_busca = isset($_GET['busca']) ? trim($_GET['busca']) : '';

    // Constrói a consulta SQL com base na busca
    $sql = "SELECT * FROM usuarios WHERE coordenador_id = :coordenador_id";
    $params = [':coordenador_id' => $_SESSION['usuario_id']];

    if (!empty($termo_busca)) {
        $sql .= " AND nome LIKE :termo_busca";
        $params[':termo_busca'] = '%' . $termo_busca . '%';
    }

    $sql .= " ORDER BY nome";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $meus_cuidadores = $stmt->fetchAll();
?>
    <h2 class="mb-3">Dashboard do Coordenador</h2>
    <p class="lead mb-4">Bem-vindo, <?php echo htmlspecialchars($_SESSION['usuario_nome']); ?>!</p>

    <div class="card mb-4">
        <div class="card-body">
            <form method="get" class="row g-2 align-items-center">
                <div class="col-12 col-md-10">
                    <label for="busca" class="visually-hidden">Buscar Cuidador</label>
                    <input type="text" name="busca" id="busca" class="form-control" placeholder="Filtrar por nome do cuidador..." value="<?php echo htmlspecialchars($termo_busca); ?>">
                </div>
                <div class="col-12 col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Buscar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>Minha Equipe de Cuidadores</h3>
        <a href="adicionar.php" class="btn btn-success">Adicionar Novo Cuidador</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>Cuidador</th>
                    <th>Status</th>
                    <th>Horas Trabalhadas no Mês</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($meus_cuidadores)): ?>
                    <tr>
                        <td colspan="4" class="text-center">Nenhum cuidador encontrado com este nome.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($meus_cuidadores as $cuidador): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($cuidador['nome']); ?></td>
                            <td><span class="badge bg-<?php echo $cuidador['ativo'] ? 'success' : 'secondary'; ?>"><?php echo $cuidador['ativo'] ? 'Ativo' : 'Inativo'; ?></span></td>
                            <td><strong><?php echo calcularHorasMensais($cuidador['id'], $pdo); ?></strong></td>
                            <td>
                                <?php if ($cuidador['ativo']): ?>
                                    <a href="desativar.php?id=<?php echo $cuidador['id']; ?>&status=0" class="btn btn-warning btn-sm">Desativar</a>
                                <?php else: ?>
                                    <a href="desativar.php?id=<?php echo $cuidador['id']; ?>&status=1" class="btn btn-info btn-sm">Reativar</a>
                                <?php endif; ?>
                                <a href="/horas/listar_horas.php?id=<?php echo $cuidador['id']; ?>" class="btn btn-secondary btn-sm">Ver Detalhes</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php
    /********************************************************************************
     * VISÃO DO USUÁRIO (CUIDADOR)
     ********************************************************************************/
else:
    // (O código do usuário permanece o mesmo)
    $horas_mes = calcularHorasMensais($_SESSION['usuario_id'], $pdo);
?>
    <h2 class="mb-3">Dashboard do Cuidador</h2>
    <div class="card mb-4">
        <div class="card-header">Olá, <?php echo htmlspecialchars($_SESSION['usuario_nome']); ?>!</div>
        <div class="card-body">
            <div class="row text-center mb-3">
                <div class="col">
                    <h5>Resumo Mensal</h5>
                    <p class="fs-4"><strong><?php echo $horas_mes; ?></strong></p>
                    <small>Total de horas trabalhadas este mês.</small>
                </div>
            </div>
            <hr>
            <h5 class="card-title mt-4">Registro de Ponto</h5>
            <p class="card-text">Clique no botão abaixo para registrar sua entrada ou saída.</p>
            <form id="form-ponto" action="/horas/registrar_ponto.php" method="post">
                <button type="submit" class="btn btn-primary btn-lg">Registrar Ponto Agora</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>