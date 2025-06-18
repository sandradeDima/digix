<?php
/**
 * Utils\get_winner.php — VERBOSE + RANKED OUTPUT + MAIN CARDS
 * ------------------------------------------------------------
 *  Adds `main_cards` to each result entry, showing only the cards
 *  that form the core of the hand (pair, trips, straight, etc.).
 */
namespace App\Utils;

class PokerHandEvaluator
{
    private const DEBUG = false; // set true for logs
    private static function log($m){ if(self::DEBUG) error_log($m); }

    /* ---------------- CARD & CATEGORY CONSTANTS ---------------- */
    private const RANKS=[ '2'=>2,'3'=>3,'4'=>4,'5'=>5,'6'=>6,'7'=>7,'8'=>8,'9'=>9,'10'=>10,'J'=>11,'Q'=>12,'K'=>13,'A'=>14 ];
    private const CAT_NAMES=[ 0=>'High Card',1=>'Pair',2=>'Two Pair',3=>'Three of a Kind',4=>'Straight',5=>'Flush',6=>'Full House',7=>'Four of a Kind',8=>'Straight Flush'];
    private const CAT_HIGH_CARD=0, CAT_PAIR=1, CAT_TWO_PAIR=2, CAT_TRIPS=3, CAT_STRAIGHT=4, CAT_FLUSH=5, CAT_FULL_HOUSE=6, CAT_FOUR_OF_KIND=7, CAT_STRAIGHT_FLUSH=8;

    /* --------------- PUBLIC API -------------- */
    public static function getWinner(array $community,array $players):array
    {
        $norm=fn($c)=>is_array($c)?['valor'=>$c['valor'],'palo'=>$c['palo']]:['valor'=>$c->valor,'palo'=>$c->palo];
        $community=array_map($norm,$community);
        $results=[];
        foreach($players as $pl){
            $hole=array_map($norm,$pl['cartas']);
            $detail=self::bestHandDetail(array_merge($community,$hole));
            $results[]=[
                'player_id'=>$pl['user_id'],
                'score'=>$detail['score'],
                'hand'=>$detail['hand'],            // full 5-card best hand
                'hand_name'=>$detail['name'],
                'main_cards'=>$detail['main'],      // only the combo cards
            ];
        }
        usort($results,fn($a,$b)=>self::compare($b['score'],$a['score']));
        $place=0;$prev=null;$rankings=[];
        foreach($results as $r){
            $place=($prev!==null&&self::compare($r['score'],$prev)===0)?$place:$place+1;
            $rankings[]=[
                'place'=>$place,
                'player_id'=>$r['player_id'],
                'hand'=>$r['hand'],
                'hand_name'=>$r['hand_name'],
                'main_cards'=>$r['main_cards'],
            ];
            $prev=$r['score'];
        }
        $winnerIds=array_column(array_filter($rankings,fn($r)=>$r['place']===1),'player_id');
        return[
            'winner_id'=>$winnerIds[0],
            'winning_hand'=>$rankings[0]['hand'],
            'winning_hand_name'=>$rankings[0]['hand_name'],
            'main_cards'=>$rankings[0]['main_cards'],
            'rankings'=>$rankings,
        ];
    }

    /* ---------- INTERNAL DETAIL ---------- */
    private static function bestHandDetail(array $cards):array
    {
        $bestScore=null;$bestHand=null;
        foreach(self::combinations($cards,5) as $combo){
            $score=self::scoreFive($combo);
            if($bestScore===null||self::compare($score,$bestScore)>0){$bestScore=$score;$bestHand=$combo;}
        }
        return[
            'score'=>$bestScore,
            'hand'=>$bestHand,
            'name'=>self::nameFromScore($bestScore),
            'main'=>self::extractMainCards($bestHand,$bestScore),
        ];
    }

    private static function nameFromScore(array $s):string{ return ($s[0]===self::CAT_STRAIGHT_FLUSH&&$s[1]===14)?'Royal Flush':self::CAT_NAMES[$s[0]]; }

    /* Extract only the combo cards forming the ranked hand */
    private static function extractMainCards(array $hand,array $score):array
    {
        $hand=array_map(fn($c)=>['valor'=>$c['valor'],'palo'=>$c['palo']],$hand);
        $cat=$score[0];
        $filterByRank=function(array $ranks)use($hand){ return array_values(array_filter($hand,fn($c)=>in_array($c['valor'],$ranks,true))); };

        switch($cat){
            case self::CAT_PAIR:          return $filterByRank([self::rankToValor($score[1])]);
            case self::CAT_TRIPS:         return $filterByRank([self::rankToValor($score[1])]);
            case self::CAT_TWO_PAIR:      return $filterByRank([self::rankToValor($score[1]),self::rankToValor($score[2])]);
            case self::CAT_FOUR_OF_KIND:  return $filterByRank([self::rankToValor($score[1])]);
            case self::CAT_FULL_HOUSE:    return $filterByRank([self::rankToValor($score[1]),self::rankToValor($score[2])]);
            default:                      return $hand; // straight, flush, high card – all 5 cards matter
        }
    }

    /* Helper convert numeric rank back to valor string */
    private static function rankToValor(int $rank):string{ return array_search($rank,self::RANKS,true); }

    /* ---------- SCORING ---------- */
    private static function scoreFive(array $cards):array
    {
        $cards=array_map(fn($c)=>is_array($c)?$c:['valor'=>$c->valor,'palo'=>$c->palo],$cards);
        $r=array_map(fn($c)=>self::RANKS[$c['valor']],$cards); rsort($r);
        $isFlush=count(array_unique(array_column($cards,'palo')))===1;
        $isStraight=self::isStraight($r,$top);
        $cnt=array_count_values($r); arsort($cnt); $grp=array_keys($cnt); $fr=array_values($cnt);
        if($isFlush&&$isStraight)               return [self::CAT_STRAIGHT_FLUSH,$top];
        if($fr[0]===4)                          return [self::CAT_FOUR_OF_KIND, $grp[0],$grp[1]];
        if($fr[0]===3&&$fr[1]===2)              return [self::CAT_FULL_HOUSE,   $grp[0],$grp[1]];
        if($isFlush)                            return array_merge([self::CAT_FLUSH],$r);
        if($isStraight)                         return [self::CAT_STRAIGHT,$top];
        if($fr[0]===3){ $k=array_values(array_diff($r,[$grp[0]])); return array_merge([self::CAT_TRIPS,$grp[0]],$k);}
        if($fr[0]===2&&$fr[1]===2){ $hi=max($grp[0],$grp[1]);$lo=min($grp[0],$grp[1]); return [self::CAT_TWO_PAIR,$hi,$lo,$grp[2]];}
        if($fr[0]===2){ $k=array_values(array_diff($r,[$grp[0]])); return array_merge([self::CAT_PAIR,$grp[0]],$k);}
        return array_merge([self::CAT_HIGH_CARD],$r);
    }

    private static function isStraight(array $r,&$top):bool
    { $u=array_values(array_unique($r)); if(count($u)<5)return false; if($u===[14,5,4,3,2]){$top=5;return true;} for($i=1;$i<5;$i++) if($u[$i-1]-1!==$u[$i]) return false; $top=$u[0]; return true; }

    private static function compare(array $a,array $b):int
    { for($i=0,$L=max(count($a),count($b));$i<$L;$i++){ $ai=$a[$i]??0;$bi=$b[$i]??0;if($ai===$bi)continue; return $ai>$bi?1:-1;} return 0; }

    /* n-choose-k generator */
    private static function combinations(array $set,int $k):\Generator
    { $n=count($set); if($k>$n)return; $idx=range(0,$k-1); while(true){ yield array_intersect_key($set,array_flip($idx)); $i=$k-1; while($i>=0&&$idx[$i]===$i+$n-$k) $i--; if($i<0) break; $idx[$i]++; for($j=$i+1;$j<$k;$j++) $idx[$j]=$idx[$j-1]+1; } }
}
?>
