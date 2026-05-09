<?php

namespace OCA\NCDownloader\Controller;

use OCA\NCDownloader\Spotdl\Spotdl;
use OCA\NCDownloader\Tools\Helper;
use OCA\NCDownloader\Tools\folderScan;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IL10N;
use OCP\IRequest;

class SpotdlController extends Controller
{
    private $uid;
    private $spotdl;

    public function __construct(
        string $appName,
        IRequest $request,
        string $UserId,
        IL10N $IL10N,
        Spotdl $spotdl
    ) {
        parent::__construct($appName, $request);
        $this->uid = $UserId;
        $this->spotdl = $spotdl;
    }

    /**
     * @NoAdminRequired
     */
    public function Download(string $url, ?string $format = 'mp3'): JSONResponse
    {
        $dlDir = $this->spotdl->getDownloadDir();
        if (!is_writable($dlDir)) {
            return new JSONResponse(['error' => sprintf('%s is not writable', $dlDir)]);
        }

        $url = trim($url);
        $allowedFormats = ['mp3', 'm4a', 'opus', 'ogg', 'flac', 'wav'];
        $this->spotdl->audioFormat = in_array($format, $allowedFormats, true) ? $format : 'mp3';
        $this->spotdl->dbDlPath = Helper::getDownloadDir();

        $resp = $this->spotdl->download($url);
        folderScan::sync(true);
        return new JSONResponse($resp);
    }
}
