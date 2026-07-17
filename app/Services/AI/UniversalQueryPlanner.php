<?php

namespace App\Services\AI;

use App\Services\AI\Schemas\AiSchemaRegistry;
use Illuminate\Support\Str;

class UniversalQueryPlanner
{
    public function __construct(protected AiSchemaRegistry $schemas, protected AiMetadataService $metadata) {}

    public function plan(string $message): array
    {
        $text = Str::of($message)->lower()->squish()->toString();
        $schema = $this->schemas->get();
        $meta = $this->metadata->get()['entities'] ?? [];
        $entity = $this->detectEntity($text, $schema);
        $action = $this->detectAction($text);
        $property = $entity ? $this->detectProperty($text, $schema[$entity]) : null;
        $filters = $entity ? $this->detectFilters($text, $schema[$entity], $meta[$entity] ?? []) : [];
        $groupBy = $entity ? $this->detectGroup($text, $schema[$entity]) : null;

        if ($property && in_array($action, ['ask','list'], true)) $action = 'get_property';
        if (!$entity && $action !== 'overview' && $action !== 'system_guide') $action = 'unknown';

        return [
            'action'=>$action,'entity'=>$entity,'property'=>$property,'filters'=>$filters,
            'groupBy'=>$groupBy,'sort'=>$this->detectSort($text),'topic'=>null,'clarification'=>null,
        ];
    }

    private function detectEntity(string $text,array $schemas): ?string
    {
        $scores=[];
        foreach ($schemas as $entity=>$schema) {
            $scores[$entity]=0;
            foreach ($schema['keywords'] ?? [] as $term) if ($this->contains($text,$term)) $scores[$entity]+=strlen($term)+5;
            foreach ($schema['fields'] ?? [] as $field=>$cfg) foreach ($cfg['keywords'] ?? [] as $term) if ($this->contains($text,$term)) $scores[$entity]+=3;
            foreach ($schema['relationships'] ?? [] as $cfg) foreach ($cfg['keywords'] ?? [] as $term) if ($this->contains($text,$term)) $scores[$entity]+=2;
        }
        arsort($scores);
        $entity=array_key_first($scores);
        return $entity !== null && ($scores[$entity] ?? 0)>0 ? $entity : null;
    }

    private function detectAction(string $text): string
    {
        if (preg_match('/\\b(summary|overview|dashboard|buod)\\b/u',$text)) return 'overview';
        if (preg_match('/\\b(paano|how|meaning|ibig sabihin|ano ang purpose)\\b/u',$text)) return 'system_guide';
        if (preg_match('/\\b(ilang|count|total|bilang)\\b/u',$text)) return 'count';
        if (preg_match('/\\b(pinakamarami|most|highest|maximum)\\b/u',$text)) return 'max';
        if (preg_match('/\\b(pinakakaunti|least|lowest|minimum)\\b/u',$text)) return 'min';
        if (preg_match('/\\b(ipakita|show|list|lahat|aling|which|sino sino|ano ano)\\b/u',$text)) return 'list';
        return 'ask';
    }

    private function detectProperty(string $text,array $schema): ?string
    {
        $best=null;$score=0;
        foreach (array_merge($schema['fields'] ?? [],$schema['relationships'] ?? []) as $name=>$cfg) {
            foreach ($cfg['keywords'] ?? [$name] as $term) if ($this->contains($text,$term) && strlen($term)>$score) {$best=$name;$score=strlen($term);}
        }
        return $best;
    }

    private function detectFilters(string $text,array $schema,array $meta): array
    {
        $filters=[];
        foreach (($meta['sample_values'] ?? []) as $field=>$values) {
            if (!isset($schema['fields'][$field])) continue;
            if ($v=$this->bestValue($text,$values)) $filters[$field]=$v;
        }
        foreach (($meta['relationships'] ?? []) as $name=>$config) {
            if ($v=$this->bestValue($text,$config['values'] ?? [])) $filters[$name]=$v;
        }
        if (isset($schema['relationships']['employee'])) {
            if (preg_match('/\\b(walang gumagamit|unassigned|not assigned)\\b/u',$text)) $filters['_assignment']='unassigned';
            elseif (preg_match('/\\b(may gumagamit|assigned)\\b/u',$text)) $filters['_assignment']='assigned';
        }
        if (isset($schema['fields']['warranty_end'])) {
            if (preg_match('/\\b(expired|paso)\\b/u',$text)) $filters['_warranty']='expired';
            elseif (preg_match('/\\b(expiring|malapit mag expire)\\b/u',$text)) $filters['_warranty']='expiring';
            elseif (preg_match('/\\b(active warranty|may warranty)\\b/u',$text)) $filters['_warranty']='active';
        }
        return $filters;
    }

    private function detectGroup(string $text,array $schema): ?string
    {
        if (!preg_match('/\\b(per|bawat|breakdown|group by)\\b/u',$text)) return null;
        foreach (array_keys($schema['relationships'] ?? []) as $name) if ($this->contains($text,$name)) return $name;
        foreach (array_keys($schema['fields'] ?? []) as $name) if ($this->contains($text,str_replace('_',' ',$name))) return $name;
        return null;
    }

    private function detectSort(string $text): ?string
    {
        if (preg_match('/\\b(latest|newest|pinakabago)\\b/u',$text)) return 'latest';
        if (preg_match('/\\b(oldest|pinakaluma)\\b/u',$text)) return 'oldest';
        return null;
    }

    private function bestValue(string $text,array $values): mixed
    {
        $best=null;$length=0;
        foreach ($values as $value) {
            $v=Str::of((string)$value)->lower()->squish()->toString();
            if ($v!=='' && $this->contains($text,$v) && mb_strlen($v)>$length) {$best=$value;$length=mb_strlen($v);}
        }
        return $best;
    }

    private function contains(string $text,string $term): bool
    {
        $term=Str::of($term)->lower()->squish()->toString();
        return $term!=='' && preg_match('/(?<![\\pL\\pN])'.preg_quote($term,'/').'(?![\\pL\\pN])/u',$text)===1;
    }
}
