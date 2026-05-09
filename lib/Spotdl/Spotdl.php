<?php

namespace OCA\NCDownloader\Spotdl;

use OCA\NCDownloader\Spotdl\Helper as SpotdlHelper;
use OCA\NCDownloader\Tools\Helper;
use Symfony\Component\Process\Process;

class Spotdl
{
    public $audioFormat = 'mp3';
    public $dbDlPath = null;
    private $bin = 'spotdl';
    private $downloadDir;
    private $timeout = 60 * 60 * 10; // 10 hours
    private $outTpl = '{artists} - {title}.{output-ext}';
    private $defaultDir = '/tmp/downloads';
    public $helper;

    public function __construct(array $options)
    {
        $options += ['downloadDir' => '/tmp/downloads', 'binary' => ''];
        if (!empty($options['binary'])) {
            $this->bin = $options['binary'];
        }
        $this->setDownloadDir($options['downloadDir']);
    }

    public function setDownloadDir(string $dir)
    {
        $this->downloadDir = rtrim($dir, '/');
    }

    public function getDownloadDir(): string
    {
        return $this->downloadDir;
    }

    public function version(): ?string
    {
        $process = new Process([$this->bin, '--version']);
        $process->run();
        if ($process->isSuccessful()) {
            return trim($process->getOutput());
        }
        return null;
    }

    public function download(string $url): array
    {
        $this->helper = SpotdlHelper::create();
        $this->downloadDir = $this->downloadDir ?? $this->defaultDir;
        $outputPath = $this->downloadDir . '/' . $this->outTpl;

        $cmd = [
            $this->bin,
            'download',
            $url,
            '--format', $this->audioFormat,
            '--output', $outputPath,
        ];

        $process = new Process($cmd);
        $process->setTimeout($this->timeout);
        $data = ['link' => $url, 'path' => $this->dbDlPath, 'ext' => $this->audioFormat];

        $process->run(function ($type, $buffer) use ($data, $process) {
            if (Process::ERR === $type) {
                $this->helper->log($buffer);
            } else {
                $data['pid'] = $process->getPid();
                $this->helper->run($buffer, $data);
            }
        });

        if ($process->isSuccessful()) {
            $this->helper->updateStatus(Helper::STATUS['COMPLETE']);
            return ['message' => $this->helper->file ?? 'Download complete'];
        }

        $errorOutput = trim($process->getErrorOutput() ?: $process->getOutput());
        return ['error' => $errorOutput ?: 'spotdl failed with no output'];
    }
}
