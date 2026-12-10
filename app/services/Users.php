<?php

declare(strict_types=1);

namespace App\Services;

use Dasintranet\Framework\Db;

final class Users
{
    public static function list(string $search = '', int $page = 1): array
    {
        $page = max(1, min(100000, $page));
        $offset = ($page - 1) * 10;
        $like = '%' . $search . '%';
        $params = [$like, $like];
        return [
            'items' => Db::select('SELECT id, name, email, active FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY id LIMIT 10 OFFSET ' . $offset, $params),
            'total' => (int) Db::value('SELECT COUNT(*) FROM users WHERE name LIKE ? OR email LIKE ?', $params),
            'page' => $page,
        ];
    }
    public static function get(int $id): object|false { return Db::find('users', $id); }
    public static function validate(mixed $data, ?object $old = null): array
    {
        if (!is_array($data)) { throw new \InvalidArgumentException('Expected an object or form fields'); }
        $name = $data['name'] ?? $old?->name ?? '';
        $email = $data['email'] ?? $old?->email ?? '';
        $active = $data['active'] ?? $old?->active ?? 1;
        if (!is_string($name) || trim($name) === '' || strlen($name) > 120 || !is_string($email) || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($active, [0,1,'0','1',false,true], true)) {
            throw new \InvalidArgumentException(Demo::t('Nombre, correo o estado inválidos.', 'Invalid name, email or status.'));
        }
        return [trim($name), strtolower(trim($email)), (int) $active];
    }
    public static function create(array $data): string|false
    {
        Db::insert('INSERT INTO users (name, email, active) VALUES (?, ?, ?)', $data);
        return Db::lastInsertId();
    }
    public static function update(int $id, array $data): void { Db::update('UPDATE users SET name = ?, email = ?, active = ? WHERE id = ?', [...$data, $id]); }
    public static function delete(int $id): int { return Db::delete('DELETE FROM users WHERE id = ?', [$id]); }
}
