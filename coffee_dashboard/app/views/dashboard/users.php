<?php // app/views/dashboard/users.php ?>

<div class="container">
    <h2 class="text-danger mb-4">🛡️ Quản lý Người dùng (Admin)</h2>

    <?php if (isset($errorMessage)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorMessage) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <h5 class="card-title">Danh sách người dùng hệ thống</h5>
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Tên người dùng</th>
                        <th scope="col">Email</th>
                        <th scope="col">Vai trò</th>
                        <th scope="col">Số lượt phân tích</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users_stats)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">Không tìm thấy người dùng nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users_stats as $stat): ?>
                            <tr>
                                <th scope="row"><?= $stat['id'] ?></th>
                                <td><?= htmlspecialchars($stat['username']) ?></td>
                                <td><?= htmlspecialchars($stat['email']) ?></td>
                                <td>
                                    <?php if ($stat['role'] === 'admin'): ?>
                                        <span class="badge bg-danger"><?= $stat['role'] ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= $stat['role'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $stat['prediction_count'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>