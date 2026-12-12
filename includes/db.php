<?php
/** Kết nối CSDL dùng chung (PDO, câu lệnh chuẩn bị sẵn). */
class DB
{
    private static $pdo = null;

    public static function conn()
    {
        if (self::$pdo === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ));
            self::$pdo->exec("SET time_zone = '" . date('P') . "'");
        }
        return self::$pdo;
    }

    /** Tên bảng có tiền tố: DB::t('xa') → xtm_xa */
    public static function t($name) { return DB_PREFIX . $name; }

    public static function query($sql, array $params = array())
    {
        $st = self::conn()->prepare($sql);
        $st->execute($params);
        return $st;
    }
    public static function all($sql, array $params = array()) { return self::query($sql, $params)->fetchAll(); }
    public static function one($sql, array $params = array()) { $r = self::query($sql, $params)->fetch(); return $r ?: null; }
    public static function val($sql, array $params = array()) { $r = self::query($sql, $params)->fetchColumn(); return $r === false ? null : $r; }
    public static function exec($sql, array $params = array()) { return self::query($sql, $params)->rowCount(); }
    public static function id() { return (int)self::conn()->lastInsertId(); }

    public static function insert($table, array $data)
    {
        $cols = array_keys($data);
        $sql = 'INSERT INTO ' . self::t($table) . ' (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
        self::query($sql, array_values($data));
        return self::id();
    }

    public static function update($table, array $data, $where, array $whereParams = array())
    {
        $set = array();
        foreach (array_keys($data) as $c) $set[] = '`' . $c . '`=?';
        $sql = 'UPDATE ' . self::t($table) . ' SET ' . implode(',', $set) . ' WHERE ' . $where;
        return self::exec($sql, array_merge(array_values($data), $whereParams));
    }

    public static function tableExists($name)
    {
        try {
            return (bool)self::val('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', array(self::t($name)));
        } catch (Exception $e) { return false; }
    }

    public static function begin() { self::conn()->beginTransaction(); }
    public static function commit() { self::conn()->commit(); }
    public static function rollback() { if (self::conn()->inTransaction()) self::conn()->rollBack(); }
}
