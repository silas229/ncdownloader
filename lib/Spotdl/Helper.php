<?php

namespace OCA\NCDownloader\Spotdl;

use OCA\NCDownloader\Db\Helper as DbHelper;
use OCA\NCDownloader\Tools\Helper as ToolsHelper;

class Helper
{
    public $file = null;
    protected $dbconn;
    protected $tablename;
    protected $user;
    protected $gid;
    protected $status;

    public function __construct()
    {
        $this->dbconn = new DbHelper();
        $this->tablename = $this->dbconn->queryBuilder->getTableName('ncdownloader_info');
        $this->user = \OC::$server->getUserSession()->getUser()->getUID();
    }

    public static function create(): static
    {
        return new static();
    }

    public function log(string $message): void
    {
        ToolsHelper::debug($message);
    }

    public function run(string $buffer, array $extra): void
    {
        if (!$this->gid) {
            $this->gid = ToolsHelper::generateGID($extra['link']);
        }

        // spotdl outputs: Downloaded "Song Title" to /path/to/song.mp3
        if (preg_match('/Downloaded\s+"(.+?)"\s+to\s+(.+)/i', $buffer, $matches)) {
            $filePath = trim($matches[2]);
            $this->file = basename($filePath);
            $this->save($filePath, $extra);
        }
    }

    public function updateStatus(?int $status = null): void
    {
        if (isset($status)) {
            $this->status = $status;
        }
        if ($this->gid) {
            $this->dbconn->updateStatus($this->gid, $this->status);
        }
    }

    protected function save(string $file, array $extra): void
    {
        $serialized = serialize($extra);
        if ($this->dbconn->getDBType() === 'pgsql') {
            if (function_exists('pg_escape_bytea')) {
                $serialized = pg_escape_bytea($serialized);
            }
        }
        $data = [
            'uid'       => $this->user,
            'gid'       => $this->gid,
            'type'      => ToolsHelper::DOWNLOADTYPE['YOUTUBE-DL'],
            'filename'  => basename($file),
            'status'    => ToolsHelper::STATUS['ACTIVE'],
            'timestamp' => time(),
            'data'      => $serialized,
        ];
        $this->dbconn->insert($data);
    }
}
