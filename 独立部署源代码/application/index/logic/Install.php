<?php
// +----------------------------------------------------------------------
// | WZYCODING [ SIMPLE SOFTWARE IS THE BEST ]
// +----------------------------------------------------------------------
// | Copyright (c) 2018~2025 wzycoding All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( https://spdx.org/licenses/GPL-2.0.html )
// +----------------------------------------------------------------------
// | Author: wzycoding <wzycoding@qq.com>
// +----------------------------------------------------------------------
namespace app\index\logic;
use think\Db;
use think\Config;
use think\Log;

class Install extends Base{
    protected $_serverResult = [
        'server'  => [null, null],
        'phpver'  => [null, null],
        'path' => [null, null],
    ];
    protected $_extensionResult = [
        'curl'=>[null, null],
        'gd2'=>[null, null],
        'openssl'=>[null, null],
        'pdo_mysql'=>[null, null],
        'pdo_sqlite'=>[null, null],
        'zip'=>[null, null],
        'mbstring'=>[null, null],
        'fileinfo'=>[null, null]
    ];
    protected $_privilegeResult = [
        'local'=>[null, null],
        'report'=>[null, null],
        'temp'=>[null, null],
        'runtime'=>[null, null],
        'public/upload'=>[null, null],
        'public/export'=>[null, null],
        'public/qrcode'=>[null, null],
        'public/import'=>[null, null]
    ];
    public function checkServer(){
        global $_SERVER;
        //server
        $this->_serverResult['server'][0] = $_SERVER['SERVER_SOFTWARE'];
        $this->_serverResult['server'][1] = true;
        //phpver
        $this->_serverResult['phpver'][0] = PHP_VERSION;
        if (version_compare(PHP_VERSION, '7.4.0') >= 0) {
            $this->_serverResult['phpver'][1] = true;
        } else {
            $this->_serverResult['phpver'][1] = false;
        }
        //path
        $this->_serverResult['path'][0] = ROOT_PATH;
        $this->_serverResult['path'][1] = true;
        return $this->_serverResult;
    }
    public function checkExtension(){
        //curl
        if (function_exists("curl_version")) {
            $info = curl_version();
            $this->_extensionResult['curl'][0] = $info['version'];
            $this->_extensionResult['curl'][1] = true;
        }
        //zip
        if (class_exists('ZipArchive')) {
            $this->_extensionResult['zip'][0] = ' ';
            $this->_extensionResult['zip'][1] = true;
        }
        //fileinfo
        if (extension_loaded('fileinfo')) {
            $this->_extensionResult['fileinfo'][0] = ' ';
            $this->_extensionResult['fileinfo'][1] = true;
        }
        //gd2
        if (function_exists("gd_info")) {
            $info = gd_info();
            $this->_extensionResult['gd2'][0] = $info['GD Version'];
            $this->_extensionResult['gd2'][1] = true;
        }
        //mbstring
        if (function_exists("mb_language")) {
            $this->_extensionResult['mbstring'][0] = mb_language();
            $this->_extensionResult['mbstring'][1] = true;
        }
        //pdo_mysql, pdo_sqlite
        if (class_exists("PDO", false)) {
            if (extension_loaded('pdo_mysql')) {
                $this->_extensionResult['pdo_mysql'][0] = ' ';
                $this->_extensionResult['pdo_mysql'][1] = true;
            }
            if (extension_loaded('pdo_sqlite')) {
                $a = \PDO::getAvailableDrivers();
                $v = '';
                if (in_array('sqlite', $a)) {
                    $v .= 'sqlite3';
                }
                if (in_array('sqlite2', $a)) {
                    $v .= ' sqlite2';
                }
                $this->_extensionResult['pdo_sqlite'][0] = $v;
                $this->_extensionResult['pdo_sqlite'][1] = true;
            }
        }
        //openssl
        if (defined('OPENSSL_VERSION_TEXT')) {
            $this->_extensionResult['openssl'][0] = OPENSSL_VERSION_TEXT;
            $this->_extensionResult['openssl'][1] = true;
        }
        return $this->_extensionResult;
    }
    public function checkPrivilege(){
        foreach($this->_privilegeResult as $path=>&$result){
            $s = $this->GetFilePerms(ROOT_PATH . $path);
            $o = $this->GetFilePermsOct(ROOT_PATH . $path);
            $isWritable = is_writable(ROOT_PATH . $path);
            $result[0] = $s . ' | ' . $o;

            if (substr($s, 0, 1) == '-') {
                $result[1] = ($isWritable && (substr($s, 1, 1) == 'r' && substr($s, 2, 1) == 'w' && substr($s, 4, 1) == 'r' && substr($s, 7, 1) == 'r')) ? true : false;
            } else {
                $result[1] = ($isWritable && (substr($s, 1, 1) == 'r' && substr($s, 2, 1) == 'w' && substr($s, 3, 1) == 'x' && substr($s, 4, 1) == 'r' && substr($s, 7, 1) == 'r' && substr($s, 6, 1) == 'x' && substr($s, 9, 1) == 'x')) ? true : false;
            }
        }
        return $this->_privilegeResult;
    }
    /**
     * 获取文件权限.
     *
     * @param string $f 文件名
     *
     * @return string|null 返回文件权限，数值格式，如0644
     */
    private function GetFilePermsOct($f){
        if (!file_exists($f)) {
            return '';
        }
        return substr(sprintf('%o', fileperms($f)), -4);
    }

    /**
     * 获取文件权限.
     *
     * @param string $f 文件名
     *
     * @return string|null 返回文件权限，字符表达格式，如-rw-r--r--
     */
    private function GetFilePerms($f){
        if (!file_exists($f)) {
            return '';
        }

        $perms = fileperms($f);
        switch ($perms & 0xF000) {
            case 0xC000: // socket
                $info = 's';
                break;
            case 0xA000: // symbolic link
                $info = 'l';
                break;
            case 0x8000: // regular
                $info = '-';
                break;
            case 0x6000: // block special
                $info = 'b';
                break;
            case 0x4000: // directory
                $info = 'd';
                break;
            case 0x2000: // character special
                $info = 'c';
                break;
            case 0x1000: // FIFO pipe
                $info = 'p';
                break;
            default: // unknown
                $info = 'u';
        }

        // Owner
        $info .= (($perms & 0x0100) ? 'r' : '-');
        $info .= (($perms & 0x0080) ? 'w' : '-');
        $info .= (($perms & 0x0040) ? (($perms & 0x0800) ? 's' : 'x') : (($perms & 0x0800) ? 'S' : '-'));

        // Group
        $info .= (($perms & 0x0020) ? 'r' : '-');
        $info .= (($perms & 0x0010) ? 'w' : '-');
        $info .= (($perms & 0x0008) ? (($perms & 0x0400) ? 's' : 'x') : (($perms & 0x0400) ? 'S' : '-'));

        // Other
        $info .= (($perms & 0x0004) ? 'r' : '-');
        $info .= (($perms & 0x0002) ? 'w' : '-');
        $info .= (($perms & 0x0001) ? (($perms & 0x0200) ? 't' : 'x') : (($perms & 0x0200) ? 'T' : '-'));

        return $info;
    }
    /**
     * 创建数据库, 如果数据库已经存在，则直接返回
     * @param array $formData
     * @return bool
     * @throws Exception
     */
    public function createDb(array $formData){
        // 以未选中目标库的方式连接服务器，目标库可能尚不存在
        $config = array_merge(Config::get('database'), [
            'hostname' => $formData['hostname'],
            'database' => '',
            'username' => $formData['username'],
            'password' => $formData['password'],
            'hostport' => $formData['hostport'],
        ]);
        $conn = Db::connect($config);
        // 库名来自表单，反引号包裹并转义其中的反引号，防止标识符注入
        $dbName = str_replace('`', '``', $formData['database']);
        $charset = Config::get('database.charset');
        // IF NOT EXISTS 保证库已存在时不报错、直接返回
        $conn->execute("CREATE DATABASE IF NOT EXISTS `{$dbName}` DEFAULT CHARACTER SET {$charset}");
        return true;
    }
    /**
     * 导入数据库
     * @param array $formData
     * @return bool
     * @throws Exception
     */
    public function importDb(array $formData){
        Config::set('database', array_merge(Config::get('database'), [
            // 服务器地址
            'hostname' => $formData['hostname'],
            // 数据库名
            'database' => $formData['database'],
            // 数据库用户名
            'username' => $formData['username'],
            // 数据库密码
            'password' => $formData['password'],
            // 数据库连接端口
            'hostport' => $formData['hostport'],
        ]));
        Db::connect();
        $sqlFile = ROOT_PATH . 'db' . DS . 'db.sql';
        if(!file_exists($sqlFile)){
            exception("初始化sql文件不存在");
        }
        $templine = '';
        $lines = file($sqlFile);
        foreach ($lines as $line) {
            if (substr($line, 0, 2) == '--' || $line == '')
                continue;
            $templine .= $line;
            if (substr(trim($line), -1, 1) == ';') {
                Db::execute($templine);
                $templine = '';
            }
        }
        //创建配置文件
        $config = [
            'hostname'        => $formData['hostname'],
            'database'        => $formData['database'],
            'username'        => $formData['username'],
            'password'        => $formData['password'],
            'hostport'        => $formData['hostport'],
        ];
        $configContent = "<?php\r\nreturn ";
        $configContent .= var_export($config, true);
        $configContent .= ";";
        $result = file_put_contents(ROOT_PATH . "local" . DS . "database.php", $configContent);
        if(!$result){
            exception("数据库配置文件写入失败");
        }
    }
}