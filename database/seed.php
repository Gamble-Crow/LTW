<?php






require_once __DIR__ . '/../config/db.php';

try {
    $pdo->beginTransaction();

    
    
    
    $password_hash = password_hash('Admin@123', PASSWORD_DEFAULT);

    $stmt_user = $pdo->prepare(
        'INSERT INTO users (username, password_hash, full_name, email, role, status)
         VALUES (:username, :pwd, :full_name, :email, :role, :status)'
    );

    $users_seed = [
        ['admin', 'Quản Trị Viên', 'admin@crm.local', 'admin', 'active'],
        ['nv01',  'Nguyễn Văn An', 'nv01@crm.local',  'staff', 'active'],
        ['nv02',  'Trần Thị Bình', 'nv02@crm.local',  'staff', 'active'],
    ];

    $user_ids = [];
    foreach ($users_seed as $u) {
        $stmt_user->execute([
            ':username'  => $u[0],
            ':pwd'       => $password_hash,
            ':full_name' => $u[1],
            ':email'     => $u[2],
            ':role'      => $u[3],
            ':status'    => $u[4],
        ]);
        $user_ids[$u[0]] = (int)$pdo->lastInsertId();
    }

    
    
    
    $stmt_type = $pdo->prepare(
        'INSERT INTO customer_types (type_name, description)
         VALUES (:name, :desc)'
    );

    $types_seed = [
        ['Tiềm năng',   'Khách hàng đang trong quá trình tiếp cận'],
        ['Thân thiết',  'Khách hàng đã giao dịch nhiều lần'],
        ['Doanh nghiệp','Khách hàng là tổ chức / doanh nghiệp'],
    ];

    $type_ids = [];
    foreach ($types_seed as $t) {
        $stmt_type->execute([':name' => $t[0], ':desc' => $t[1]]);
        $type_ids[$t[0]] = (int)$pdo->lastInsertId();
    }

    
    
    
    
    $stmt_customer = $pdo->prepare(
        'INSERT INTO customers
            (full_name, phone, email, gender, date_of_birth, address,
             type_id, assigned_user_id, status, note, deleted_at)
         VALUES
            (:full_name, :phone, :email, :gender, :dob, :address,
             :type_id, :user_id, :status, :note, :deleted_at)'
    );

    $now = date('Y-m-d H:i:s');

    $customers_seed = [
        [
            'Lê Văn Cường', '0901000001', 'cuong@example.com', 'male',
            '1990-05-12', '12 Nguyễn Huệ, Q.1, TP.HCM',
            'Tiềm năng',   'nv01', 'active', 'Quan tâm gói cơ bản', null,
        ],
        [
            'Phạm Thị Dung', '0901000002', 'dung@example.com', 'female',
            '1988-09-03', '45 Lê Lợi, Q.1, TP.HCM',
            'Thân thiết',  'nv02', 'active', 'Khách lâu năm', null,
        ],
        [
            'Hoàng Minh Đức', '0901000003', 'duc@example.com', 'male',
            '1985-12-20', '78 Trần Hưng Đạo, Q.5, TP.HCM',
            'Doanh nghiệp','nv01', 'active', 'Đại diện công ty XYZ', null,
        ],
        [
            'Đỗ Thu Hằng', '0901000004', 'hang@example.com', 'female',
            '1995-07-15', '102 CMT8, Q.3, TP.HCM',
            'Tiềm năng',   'nv02', 'active', 'Liên hệ qua website', null,
        ],
        [
            'Vũ Quang Huy', '0901000005', 'huy@example.com', 'other',
            '1992-02-28', '5 Pasteur, Q.1, TP.HCM',
            'Thân thiết',  'nv01', 'inactive', 'Đã ngưng hợp tác', $now,
        ],
    ];

    $customer_ids = [];
    foreach ($customers_seed as $c) {
        $stmt_customer->execute([
            ':full_name'  => $c[0],
            ':phone'      => $c[1],
            ':email'      => $c[2],
            ':gender'     => $c[3],
            ':dob'        => $c[4],
            ':address'    => $c[5],
            ':type_id'    => $type_ids[$c[6]],
            ':user_id'    => $user_ids[$c[7]],
            ':status'     => $c[8],
            ':note'       => $c[9],
            ':deleted_at' => $c[10],
        ]);
        $customer_ids[] = (int)$pdo->lastInsertId();
    }

    
    
    
    $stmt_itx = $pdo->prepare(
        'INSERT INTO interactions
            (customer_id, user_id, interaction_type, interaction_time,
             content, result, next_followup_date)
         VALUES
            (:customer_id, :user_id, :type, :time, :content, :result, :followup)'
    );

    $yesterday   = date('Y-m-d H:i:s', strtotime('-1 day'));
    $tomorrow    = date('Y-m-d H:i:s', strtotime('+1 day'));
    $week_later  = date('Y-m-d H:i:s', strtotime('+7 days'));
    $three_ago   = date('Y-m-d H:i:s', strtotime('-3 days'));

    $interactions_seed = [
        [
            $customer_ids[0], $user_ids['nv01'], 'call', $yesterday,
            'Gọi tư vấn gói dịch vụ cơ bản, khách quan tâm.',
            'Khách hẹn xem hợp đồng', $tomorrow,
        ],
        [
            $customer_ids[1], $user_ids['nv02'], 'email', $yesterday,
            'Gửi email thông báo chương trình ưu đãi cho khách thân thiết.',
            'Khách đã đọc, chưa phản hồi', $week_later,
        ],
        [
            $customer_ids[2], $user_ids['nv01'], 'meeting', $now,
            'Họp tại văn phòng khách để thảo luận hợp đồng doanh nghiệp.',
            'Thống nhất bản dự thảo', $week_later,
        ],
    ];

    $interaction_ids = [];
    foreach ($interactions_seed as $itx) {
        $stmt_itx->execute([
            ':customer_id' => $itx[0],
            ':user_id'     => $itx[1],
            ':type'        => $itx[2],
            ':time'        => $itx[3],
            ':content'     => $itx[4],
            ':result'      => $itx[5],
            ':followup'    => $itx[6],
        ]);
        $interaction_ids[] = (int)$pdo->lastInsertId();
    }

    
    
    
    
    
    
    $stmt_task = $pdo->prepare(
        'INSERT INTO follow_up_tasks
            (customer_id, user_id, interaction_id,
             task_title, task_description, due_date, task_status)
         VALUES
            (:customer_id, :user_id, :interaction_id,
             :title, :desc, :due_date, :status)'
    );

    $tasks_seed = [
        [
            $customer_ids[0], $user_ids['nv01'], $interaction_ids[0],
            'Gửi báo giá gói cơ bản',
            'Soạn báo giá dựa trên cuộc gọi hôm qua.',
            $yesterday, 'pending',
        ],
        [
            $customer_ids[1], $user_ids['nv02'], $interaction_ids[1],
            'Gọi lại khách Phạm Thị Dung',
            'Hỏi phản hồi sau khi gửi email ưu đãi.',
            $tomorrow, 'pending',
        ],
        [
            $customer_ids[2], $user_ids['nv01'], $interaction_ids[2],
            'Hoàn tất bản dự thảo hợp đồng',
            'Đã ký nháy bản dự thảo với phía doanh nghiệp.',
            $three_ago, 'done',
        ],
    ];

    foreach ($tasks_seed as $t) {
        $stmt_task->execute([
            ':customer_id'    => $t[0],
            ':user_id'        => $t[1],
            ':interaction_id' => $t[2],
            ':title'          => $t[3],
            ':desc'           => $t[4],
            ':due_date'       => $t[5],
            ':status'         => $t[6],
        ]);
    }

    $pdo->commit();
    echo "Seed thành công!\n";

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "Seed lỗi: " . $e->getMessage() . "\n";
    exit(1);
}
