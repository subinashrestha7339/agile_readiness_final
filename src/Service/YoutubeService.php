<?php
// src/Service/YoutubeService.php
declare(strict_types=1);
namespace Service;

class YoutubeService {
    private string $key;
    public function __construct(){ $this->key = $_ENV['YOUTUBE_API_KEY'] ?? ''; }

    public function videosMeta(array $ids): array {
        if(!$ids) return [];
        $idstr = implode(',', array_map('strval', $ids));
        $url = 'https://www.googleapis.com/youtube/v3/videos?part=snippet,contentDetails&id='.$idstr.'&key='.$this->key;
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>20]);
        $res = curl_exec($ch); curl_close($ch);
        $out = json_decode($res, true) ?: [];
        $map = [];
        foreach(($out['items'] ?? []) as $it){
            $id = $it['id'];
            $title = $it['snippet']['title'] ?? '';
            $thumb = $it['snippet']['thumbnails']['default']['url'] ?? '';
            $dur = $it['contentDetails']['duration'] ?? 'PT0S';
            $map[$id] = ['title'=>$title,'thumb'=>$thumb,'duration_seconds'=>$this->parseISO8601Duration($dur)];
        }
        return $map;
    }




    public static function parsePlaylistId(string $input): string {
        $input = trim($input);
        if(preg_match('~[?&]list=([A-Za-z0-9_-]{6,})~', $input, $m)) return $m[1];
        return $input;
    }

    public static function parseChannelId(string $input): string {
        $input = trim($input);
        if(preg_match('~/channel/([A-Za-z0-9_-]{6,})~', $input, $m)) return $m[1];
        return $input;
    }

    public static function parseVideoId(string $input): string {
        $input = trim($input);
        if(preg_match('~(?:youtu\.be/|v=)([A-Za-z0-9_-]{6,})~', $input, $m)) return $m[1];
        return $input;
    }

    public function channelsMeta(array $ids): array {
        if(!$ids) return [];
        $idstr = implode(',', array_map('strval', $ids));
        $url = 'https://www.googleapis.com/youtube/v3/channels?part=snippet&id='.$idstr.'&key='.$this->key;
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>20]);
        $res = curl_exec($ch); curl_close($ch);
        $json = json_decode($res ?? '', true) ?? [];
        $map = [];
        foreach(($json['items'] ?? []) as $it){
            $id = $it['id'] ?? null;
            $sn = $it['snippet'] ?? [];
            $map[$id] = [
                'title' => $sn['title'] ?? null,
                'thumb' => $sn['thumbnails']['default']['url'] ?? null
            ];
        }
        return $map;
    }

    public function playlistsMeta(array $ids): array {
        if(!$ids) return [];
        $idstr = implode(',', array_map('strval', $ids));
        $url = 'https://www.googleapis.com/youtube/v3/playlists?part=snippet,contentDetails&id='.$idstr.'&key='.$this->key;
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>20]);
        $res = curl_exec($ch); curl_close($ch);
        $json = json_decode($res ?? '', true) ?? [];
        $map = [];
        foreach(($json['items'] ?? []) as $it){
            $id = $it['id'] ?? null;
            $sn = $it['snippet'] ?? [];
            $cd = $it['contentDetails'] ?? [];
            $map[$id] = [
                'title' => $sn['title'] ?? null,
                'thumb' => $sn['thumbnails']['default']['url'] ?? null,
                'itemCount' => $cd['itemCount'] ?? null
            ];
        }
        return $map;
    }

    private function parseISO8601Duration(string $dur): int {
        // Very small parser
        $pattern = '/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/';
        if(preg_match($pattern, $dur, $m)){
            $h = intval($m[1] ?? 0); $min=intval($m[2] ?? 0); $s=intval($m[3] ?? 0);
            return $h*3600 + $min*60 + $s;
        }
        return 0;
    }
}
