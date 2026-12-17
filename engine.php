<?php
/** Local spelling engine. */
if (!defined('ABSPATH')) { exit; }
final class Tanik_Spell_Checker_Engine {
    private $words = array(); private $variants = array(); private $common = array(); private $cache = array();
    public function __construct($lang, $ignored = array()) {
        $this->words = array_fill_keys(file(__DIR__.'/dictionaries/en-us.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), true);
        foreach (file(__DIR__.'/dictionaries/variants.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            list($gb,$us)=explode(' ', $line); if ($gb === $us) { continue; }
            $this->variants[$lang==='en_GB'?$us:$gb]=$lang==='en_GB'?$gb:$us;
            $this->words[$lang==='en_GB'?$gb:$us]=true;
        }
        foreach(file(__DIR__.'/dictionaries/common.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) { list($a,$b)=explode(' ',$line); $this->common[$a]=$this->variants[$b]??$b; }
        foreach($ignored as $w){$this->cache[strtolower($w)]=null;}
    }
    private function match_word($word) {
        $w=strtolower($word); if(array_key_exists($w,$this->cache)){return $this->cache[$w];}
        if(isset($this->common[$w])) { return $this->cache[$w]=array('High',$this->common[$w]); }
        if(isset($this->variants[$w])) { return $this->cache[$w]=array('Medium',$this->variants[$w]); }
        if(isset($this->words[$w]) || strlen($w)<2 || strlen($w)>45){return $this->cache[$w]=null;}
        $c=array(); $n=strlen($w); $alphabet='abcdefghijklmnopqrstuvwxyz';
        for($i=0;$i<=$n;$i++){
            $left=substr($w,0,$i); $right=substr($w,$i);
            if($i<$n){$del=$left.substr($right,1);if(isset($this->words[$del])){$c[$del]=true;}}
            if($i+1<$n){$swap=$left.$w[$i+1].$w[$i].substr($w,$i+2);if(isset($this->words[$swap])){$c[$swap]=true;}}
            for($j=0;$j<26;$j++){
                $a=$alphabet[$j]; $ins=$left.$a.$right; if(isset($this->words[$ins])){$c[$ins]=true;}
                if($i<$n){$sub=$left.$a.substr($right,1);if(isset($this->words[$sub])){$c[$sub]=true;}}
            }
        }
        $choices=array_values(array_filter(array_keys($c),function($x){return !isset($this->variants[$x]);})); sort($choices);
        return $this->cache[$w]=array(count($choices)===1?'Medium':'Low',count($choices)===1?$choices[0]:'');
    }
    public function scan($raw, $field) {
        $rows=array();
        // Exclude markup, block JSON, shortcodes, code, URLs, email addresses and HTML entities.
        $pattern='~<!--.*?-->|<(script|style|pre|code|textarea)\b[^>]*>.*?</\1\s*>|<(?:[^>"\']|"[^"]*"|\'[^\']*\')*>|\[[^\]\r\n]*\]|(?:https?://|www\.)[^\s<]+|[\w.+-]+@[\w.-]+\.[a-z]{2,}|&(?:\#x?[a-f0-9]+|[a-z]+);~is';
        $parts=preg_split($pattern,$raw,-1,PREG_SPLIT_OFFSET_CAPTURE); if($parts===false){return $rows;}
        foreach($parts as $part){
            $this->scan_text($part[0],$part[1],$raw,$field,$rows);
        }
        // Inspect only image tags already identified by the exclusion tokenizer.
        if($field==='post_content'){
            preg_match_all($pattern,$raw,$tags,PREG_OFFSET_CAPTURE);
            foreach($tags[0] as $tag){
                if(!preg_match('~^<img\\b~i',$tag[0])){continue;}
                preg_match_all('~\s+([a-zA-Z_:][-a-zA-Z0-9_:.]*)(?:\s*=\s*(?:"([^"]*)"|\x27([^\x27]*)\x27|[^\s>]+))?~s',$tag[0],$attrs,PREG_SET_ORDER|PREG_OFFSET_CAPTURE|PREG_UNMATCHED_AS_NULL);
                foreach($attrs as $attr){
                    if(strtolower($attr[1][0])!=='alt'){continue;}
                    $value=$attr[2][0]!==null?$attr[2]:$attr[3];
                    if($value[0]===null){continue;}
                    foreach(preg_split('~&(?:\#x?[a-f0-9]+|[a-z]+);~i',$value[0],-1,PREG_SPLIT_OFFSET_CAPTURE) as $part){$this->scan_text($part[0],$tag[1]+$value[1]+$part[1],$raw,$field,$rows);}
                }
            }
        }
        return $rows;
    }
    private function scan_text($text,$base,$raw,$field,&$rows){
        preg_match_all("~(?<![\\p{L}\\p{N}_])([A-Za-z]+(?:'[A-Za-z]+)?)(?![\\p{L}\\p{N}_])~u",$text,$matches,PREG_OFFSET_CAPTURE);
        foreach($matches[0]??array() as $token){
            list($word,$local)=$token; $info=$this->match_word($word); if(!$info){continue;}
            $offset=$base+$local; $replacement=$info[1];
            if($word===strtoupper($word)){$replacement=strtoupper($replacement);}elseif(ctype_upper($word[0])){$replacement=ucfirst($replacement);}
            if($info[0]!=='High' && $word===strtoupper($word) && strlen($word)<=7){$info[0]='Low';$replacement='';}
            $before=substr($text,0,$local); $after=substr($text,$local+strlen($word));
            $rows[]=array('key'=>$field.':'.$offset,'field'=>$field,'offset'=>$offset,'word'=>$word,'suggestion'=>$replacement,'priority'=>$info[0],'line'=>substr_count(substr($raw,0,$offset),"\n")+1,'before'=>preg_match('/.{0,70}$/us',$before,$m)?$m[0]:'', 'after'=>preg_match('/^.{0,70}/us',$after,$m)?$m[0]:'');
        }
    }
}
