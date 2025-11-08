<?php
// src/Service/DeepseekService.php
declare(strict_types=1);
namespace Service;

class DeepseekService {
    private string $apiKey;
    private string $base;

    public function __construct(){
        $this->apiKey = $_ENV['DEEPSEEK_API_KEY'] ?? '';
        $this->base = rtrim($_ENV['DEEPSEEK_BASE'] ?? 'https://api.deepseek.com', '/');
    }

    private function postJson(string $url, array $payload): ?array {
        if(!$this->apiKey) return null;
        $ch = curl_init($url);
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer '.$this->apiKey
            ],
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_TIMEOUT => 30
        ]);
        $res = curl_exec($ch);
        if ($res === false) return null;
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if($code >= 200 && $code < 300){
            $data = json_decode($res, true);
            return $data ?: null;
        }
        return null;
    }

    public function scoreAssessment(array $payload): ?array {
        // Build chat completion with strict JSON
        $sys = "You are an Agile readiness evaluator. Score the user's assessment.\n".
               "Return strictly valid JSON with keys: overall_score (0-100 integer), sections (array of {title, score}), findings (array of strings), recommendations (array of strings), summary (string). Be concise and practical.";
        $user = json_encode($payload, JSON_UNESCAPED_UNICODE);

        $req = [
            'model' => 'deepseek-chat',
            'messages' => [
                ['role'=>'system','content'=>$sys],
                ['role'=>'user','content'=>$user]
            ],
            'temperature' => 0.2,
            'response_format' => ['type'=>'json_object']
        ];
        $out = $this->postJson($this->base.'/v1/chat/completions', $req);
        if(!$out) return null;
        $content = $out['choices'][0]['message']['content'] ?? '';
        $json = json_decode($content, true);
        if(!$json){
            // Fallback wrap
            $json = ['summary'=>$content, 'overall_score'=>intval($payload['baseline']['overall'] ?? 0), 'sections'=>[], 'findings'=>[], 'recommendations'=>[]];
        }
        // Normalize
        $json['overall_score'] = max(0, min(100, intval($json['overall_score'] ?? 0)));
        return $json;
    }

    public function coachChat(array $run, ?array $summary, array $recent): string {
        $context = [
            'test_title' => $run['test_title'] ?? '',
            'baseline' => json_decode($run['score_json'] ?? 'null', true),
            'ai' => $summary
        ];
        $messages = [
            ['role'=>'system','content'=>"You are an Agile coach. Give practical, empathetic, step-by-step advice. Keep replies under 180 words."],
            ['role'=>'user','content'=>"Attempt context JSON:\n".json_encode($context, JSON_UNESCAPED_UNICODE)]
        ];
        foreach($recent as $m){ $messages[] = ['role'=>$m['role'],'content'=>$m['message']]; }

        $req = ['model'=>'deepseek-chat','messages'=>$messages,'temperature'=>0.3];
        $out = $this->postJson($this->base.'/v1/chat/completions', $req);
        $content = $out['choices'][0]['message']['content'] ?? "I'm here to help. Could you clarify what you'd like to improve first?";
        return $content;
    }
}
