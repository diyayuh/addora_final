<?php
function authenticate(): void
{
    $email = emailField();
    $password = input($_POST, 'password');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $limits = [hash('sha256', 'ip:' . $ip)=>50, hash('sha256', 'email:' . $email)=>8];
    ksort($limits);
    $allowed = transaction(function () use ($limits) {
        foreach ($limits as $key=>$limit) {
            query('INSERT INTO login_limits VALUES (?,1,DATE_ADD(NOW(), INTERVAL 15 MINUTE))
                ON DUPLICATE KEY UPDATE attempts=IF(expires_at<=NOW(),1,LEAST(attempts+1,100)),
                expires_at=IF(expires_at<=NOW(),DATE_ADD(NOW(), INTERVAL 15 MINUTE),expires_at)', [$key]);
        }
        $counts = query('SELECT bucket,attempts FROM login_limits WHERE bucket IN (?,?)', array_keys($limits))
            ->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($limits as $key=>$limit) {
            if ($counts[$key] > $limit) return false;
        }
        return true;
    });
    if (random_int(1, 100) === 1) {
        query('DELETE FROM login_limits WHERE expires_at < NOW()');
    }
    if (!$allowed) {
        http_response_code(429);
        throw new InputError('Too many sign-in attempts. Try again in 15 minutes.');
    }
    $candidate = query('SELECT id,name,email,role,password_hash FROM users WHERE email=?', [$email])->fetch();
    $hash = $candidate['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    if (strlen($password) > 72 || !password_verify($password, $hash) || !$candidate) {
        throw new InputError('Email or password is incorrect.');
    }
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        query('UPDATE users SET password_hash=? WHERE id=? AND password_hash=?',
            [password_hash($password, PASSWORD_DEFAULT), $candidate['id'], $hash]);
    }
    unset($candidate['password_hash']);
    session_regenerate_id(true);
    $_SESSION = ['user' => $candidate];
    go($candidate['role'] === 'admin' ? 'admin' : 'home');
}

function saveAccount(?int $id = null): void
{
    $name = field('name', 'Name', 100);
    $email = emailField();
    $phone = field('phone', 'Phone', 32, false);
    try {
        if ($id === null) {
            query('INSERT INTO users (name,email,phone,password_hash) VALUES (?,?,?,?)', [$name,$email,$phone,newPassword()]);
        } else {
            query('UPDATE users SET name=?,email=?,phone=? WHERE id=?', [$name,$email,$phone,$id]);
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = $email;
        }
    } catch (PDOException $error) {
        if ((int)($error->errorInfo[1] ?? 0) === 1062) {
            throw new InputError('Email is already registered.');
        }
        throw $error;
    }
}

function changePassword(int $id): void
{
    $hash = query('SELECT password_hash FROM users WHERE id=?', [$id])->fetchColumn();
    $old = input($_POST, 'current');
    if (strlen($old) > 72 || !password_verify($old, $hash)) {
        throw new InputError('Current password is incorrect.');
    }
    if (!query('UPDATE users SET password_hash=? WHERE id=? AND password_hash=?', [newPassword(),$id,$hash])->rowCount()) {
        throw new InputError('Password changed in another session. Try again.');
    }
    session_regenerate_id(true);
}
