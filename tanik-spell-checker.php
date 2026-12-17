<?php
/**
 * Plugin Name: Tanik Spell Checker
 * Description: Locally scan WordPress content for English spelling issues and review suggested corrections.
 * Version: 0.3.6
 * Author: Tanik Sarkar
 * Author URI: https://taniksarkar.in/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: tanik-spell-checker
 * Requires at least: 6.2
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) { exit; }
require_once __DIR__.'/engine.php';
final class Tanik_Spell_Checker_Admin {
    private const FIELDS=array('post_title','post_content','post_excerpt');
    public static function init(){
        add_action('admin_menu',array(__CLASS__,'menu'));
        add_action('admin_enqueue_scripts',array(__CLASS__,'assets'));
        add_action('wp_ajax_tanik_spell_checker_request',array(__CLASS__,'request'));
        add_filter('plugin_action_links_'.plugin_basename(__FILE__),array(__CLASS__,'action_links')); 
    }
    public static function action_links($links){
        if(current_user_can('manage_options')){array_unshift($links,'<a href="'.esc_url(admin_url('admin.php?page=tanik-spell-checker')).'">'.esc_html__('Dashboard','tanik-spell-checker').'</a>');}
        return $links;
    }
    public static function menu(){add_menu_page('Tanik Spell Checker','Spell Checker','manage_options','tanik-spell-checker',array(__CLASS__,'page'),'dashicons-editor-spellcheck');}
    public static function assets($hook){if($hook!=='toplevel_page_tanik-spell-checker'){return;}wp_enqueue_style('tanik-spell-checker-admin',plugins_url('assets/admin.css',__FILE__),array(),'0.3.6');wp_enqueue_script('tanik-spell-checker-admin',plugins_url('assets/admin.js',__FILE__),array(),'0.3.6',true);wp_localize_script('tanik-spell-checker-admin','tanik_spell_checker_admin',array('nonce'=>wp_create_nonce('tanik_spell_checker_request'),'url'=>admin_url('admin-ajax.php')));}
    public static function page(){if(!current_user_can('manage_options')){return;} if(!self::migrate_legacy_data()){echo '<div class="notice notice-error"><p>'.esc_html__('Could not migrate legacy spell checker data. Existing backups were retained. Check your database backup before retrying.','tanik-spell-checker').'</p></div>';return;} ?>
    <div class="wrap tanik-spell-checker"><h1>Tanik Spell Checker <small>0.3.6</small></h1><p>Local spelling review. No external API. Review all suggestions before applying changes.</p>
    <div class="tanik-spell-checker-card"><div class="tanik-spell-checker-toolbar"><label for="tanik-spell-checker-language">English language (required)</label> <select id="tanik-spell-checker-language"><option value="">Select language</option><option value="en_US">🇺🇸 US English</option><option value="en_GB">🇬🇧 UK English</option></select> <button class="button button-primary" id="tanik-spell-checker-start">Full scan</button> <button class="button" id="tanik-spell-checker-stop" disabled>Stop</button></div><progress id="tanik-spell-checker-progress" value="0" max="1"></progress><p id="tanik-spell-checker-status" role="status" aria-live="polite">Choose a language to begin.</p></div>
    <div class="tanik-spell-checker-card"><div class="tanik-spell-checker-toolbar"><label for="tanik-spell-checker-filter">Priority</label> <select id="tanik-spell-checker-filter"><option>All</option><option>High</option><option>Medium</option><option>Low</option></select> <label for="tanik-spell-checker-search">Search</label> <input type="search" id="tanik-spell-checker-search" placeholder="Page or word"> <button class="button" id="tanik-spell-checker-bulk">Fix selected</button> <button class="button" id="tanik-spell-checker-all">Fix all filtered suggestions</button></div><div class="tanik-spell-checker-toolbar tanik-spell-checker-selection"><label for="tanik-spell-checker-select-all"><input type="checkbox" id="tanik-spell-checker-select-all" disabled> Select all filtered suggestions</label><span id="tanik-spell-checker-selected-count" aria-live="polite">0 selected</span></div><p id="tanik-spell-checker-summary"></p><div id="tanik-spell-checker-pagination" class="tanik-spell-checker-toolbar"></div><div id="tanik-spell-checker-results"></div></div>
    <div class="tanik-spell-checker-card"><h2>Custom dictionary</h2><p>One word per line. Ignored words are excluded from future scans.</p><textarea id="tanik-spell-checker-ignore" rows="5" cols="45"></textarea><p><button class="button" id="tanik-spell-checker-save-ignore">Save dictionary</button></p><h2>Correction history</h2><p>Restore all retained spelling corrections with one action. Posts changed outside this plugin after their last correction will be skipped.</p><div id="tanik-spell-checker-history"></div></div></div>
    <?php }
    private static function input($k){check_ajax_referer('tanik_spell_checker_request','nonce');return isset($_POST[$k])&&is_string($_POST[$k])?sanitize_text_field(wp_unslash($_POST[$k])):'';}
    private static function fields($p){$fields=array();foreach(self::FIELDS as $f){$fields[$f]=$p->$f;}return $fields;}
    private static function hash_fields($fields){return hash('sha256',serialize(array($fields['post_title'],$fields['post_content'],$fields['post_excerpt'])));}
    private static function hash_post($p){return self::hash_fields(self::fields($p));}
    private static function valid_backup($b){
        if(!is_array($b)||!isset($b['fields'],$b['after'])||!is_array($b['fields'])||!is_string($b['after'])){return false;}
        foreach(self::FIELDS as $f){if(!isset($b['fields'][$f])||!is_string($b['fields'][$f])){return false;}}
        return !isset($b['before'])||hash_equals($b['before'],self::hash_fields($b['fields']));
    }
    private static function save_backup($id,$backup){
        update_post_meta($id,'_tanik_spell_checker_backup',wp_slash($backup));
        return get_post_meta($id,'_tanik_spell_checker_backup',true)===$backup;
    }
    private static function remember($id){
        $ids=get_option('tanik_spell_checker_history_ids',array());$ids=array_values(array_unique(array_merge(array($id),$ids)));update_option('tanik_spell_checker_history_ids',$ids,false);
        return in_array($id,get_option('tanik_spell_checker_history_ids',array()),true);
    }
    private static function forget($id){
        $ids=get_option('tanik_spell_checker_history_ids',array());update_option('tanik_spell_checker_history_ids',array_values(array_filter($ids,function($v)use($id){return (int)$v!==$id;})),false);
    }
    /** Move data from pre-0.3.5 keys without discarding retained backups. */
    private static function migrate_legacy_data() {
        // These old identifiers are intentionally used only for backward compatibility.
        $old_words = get_option('tpc_ignored', false);
        if ($old_words !== false) {
            if (!is_array($old_words)) { return false; }
            $words = array_values(array_unique(array_merge(get_option('tanik_spell_checker_ignored', array()), $old_words)));
            update_option('tanik_spell_checker_ignored', $words, false);
            if (get_option('tanik_spell_checker_ignored', array()) !== $words) { return false; }
            delete_option('tpc_ignored');
            if (get_option('tpc_ignored', false) !== false) { return false; }
        }
        $old_ids = get_option('tpc_history_ids', false);
        if ($old_ids === false) { return true; }
        if (!is_array($old_ids)) { return false; }
        foreach (array_unique(array_map('absint', $old_ids)) as $id) {
            if (!$id || !metadata_exists('post', $id, '_tpc_backup')) { continue; }
            $old = get_post_meta($id, '_tpc_backup', true);
            if (metadata_exists('post', $id, '_tanik_spell_checker_backup')) {
                if (get_post_meta($id, '_tanik_spell_checker_backup', true) !== $old) { return false; }
            } else {
                if (!self::save_backup($id, $old)) { return false; }
            }
            if (!self::remember($id)) { return false; }
            delete_post_meta($id, '_tpc_backup');
            if (metadata_exists('post', $id, '_tpc_backup')) { return false; }
        }
        delete_option('tpc_history_ids');
        return get_option('tpc_history_ids', false) === false;
    }
    private static function can_write($id){return current_user_can('edit_post',$id)&&current_user_can('unfiltered_html');}
    private static function undo_one($id){
        $p=get_post($id);$b=get_post_meta($id,'_tanik_spell_checker_backup',true);
        if(!$p||!self::can_write($id)){return new WP_Error('permission','Post unavailable or insufficient permission.');}
        if(!self::valid_backup($b)||!hash_equals($b['after'],self::hash_post($p))){return new WP_Error('conflict','Content changed or backup unavailable. Undo skipped.');}
        $restore=array_intersect_key($b['fields'],array_flip(self::FIELDS));
        $result=self::update(array_merge(array('ID'=>$id),$restore));
        if(is_wp_error($result)){return $result;}
        $new=get_post($id);
        if(!$new||!hash_equals(self::hash_fields($restore),self::hash_post($new))){return new WP_Error('restore','WordPress did not save the exact original content. Backup retained.');}
        if(!delete_post_meta($id,'_tanik_spell_checker_backup')){return new WP_Error('cleanup','Content restored but backup cleanup failed.');}
        self::forget($id);return true;
    }
    private static function scan_post($p,$engine){$rows=array();foreach(self::FIELDS as $f){$rows=array_merge($rows,$engine->scan($p->$f,$f));}return array('id'=>$p->ID,'title'=>$p->post_title,'url'=>get_permalink($p),'edit'=>get_edit_post_link($p,'raw'),'hash'=>self::hash_post($p),'rows'=>$rows);}
    private static function update($data){return wp_update_post(wp_slash($data),true);}
    public static function request(){
        check_ajax_referer('tanik_spell_checker_request','nonce'); if(!current_user_can('manage_options')){wp_send_json_error('Permission denied.',403);}
        if (!self::migrate_legacy_data()) { wp_send_json_error('Could not migrate legacy spell checker data. Existing backups were retained. Check your database backup before retrying.', 500); }
        $op=self::input('op');$lang=self::input('lang');$id=absint(self::input('id'));$ignored=get_option('tanik_spell_checker_ignored',array());
        if($op==='settings'){wp_send_json_success($ignored);}
        if($op==='ignore'){$raw=isset($_POST['words'])&&is_string($_POST['words'])?sanitize_textarea_field(wp_unslash($_POST['words'])):'';$words=preg_split('/\s+/',strtolower($raw),-1,PREG_SPLIT_NO_EMPTY);$words=array_slice(array_values(array_unique(array_filter($words,function($v){return preg_match("/^[a-z]+(?:'[a-z]+)?$/D",$v);}))),0,5000);update_option('tanik_spell_checker_ignored',$words,false);wp_send_json_success($words);}
        if($op==='history'){$ids=get_option('tanik_spell_checker_history_ids',array());$out=array();foreach($ids as $pid){$pid=absint($pid);$backup=get_post_meta($pid,'_tanik_spell_checker_backup',true);if($backup){$out[]=array('id'=>$pid,'title'=>current_user_can('edit_post',$pid)?get_the_title($pid):'#'.$pid,'legacy'=>!isset($backup['before'])||!empty($backup['legacy']));}}wp_send_json_success($out);}
        if($op==='undo_all'){
            $ids=array_values(array_unique(array_filter(array_map('absint',explode(',',self::input('ids'))))));
            if(!$ids||count($ids)>20){wp_send_json_error('Invalid undo batch.',400);}
            $out=array();$start=microtime(true);
            foreach($ids as $pid){$result=self::undo_one($pid);$out[]=array('id'=>$pid,'ok'=>!is_wp_error($result),'message'=>is_wp_error($result)?$result->get_error_message():'Restored');if(microtime(true)-$start>4){break;}}
            wp_send_json_success($out);
        }
        if($op==='list'){
            $types=get_post_types(array('public'=>true),'names');$types=array_values(array_unique(array_merge(array_diff($types,array('attachment')),array('wp_block','wp_template','wp_template_part'))));
            $page=max(1,absint(self::input('page')));$q=new WP_Query(array('post_type'=>$types,'post_status'=>array('publish','draft','pending','private','future'),'fields'=>'ids','posts_per_page'=>100,'paged'=>$page,'orderby'=>'ID','order'=>'ASC','no_found_rows'=>false,'ignore_sticky_posts'=>true));
            wp_send_json_success(array('ids'=>array_values(array_filter($q->posts,function($p){return current_user_can('edit_post',$p);})), 'pages'=>$q->max_num_pages));
        }
        if($op==='scan_batch'){
            if(!in_array($lang,array('en_US','en_GB'),true)){wp_send_json_error('Choose a language.',400);}
            $ids=array_values(array_unique(array_filter(array_map('absint',explode(',',self::input('ids'))))));
            if(!$ids||count($ids)>25){wp_send_json_error('Invalid batch size.',400);}
            $engine=new Tanik_Spell_Checker_Engine($lang,$ignored);$out=array();$failed=array();$processed=0;$start=microtime(true);
            foreach($ids as $pid){
                $post=get_post($pid);
                if(!$post||!current_user_can('edit_post',$pid)){$failed[]=$pid;}else{$out[]=self::scan_post($post,$engine);}
                ++$processed;
                if(microtime(true)-$start>4){break;}
            }
            wp_send_json_success(array('posts'=>$out,'failed'=>$failed,'processed'=>$processed));
        }
        $p=get_post($id);if(!$p||!current_user_can('edit_post',$id)){wp_send_json_error('Post unavailable or permission denied.',403);}
        if(!in_array($lang,array('en_US','en_GB'),true)){wp_send_json_error('Choose a language.',400);}
        $engine=new Tanik_Spell_Checker_Engine($lang,$ignored);$scan=self::scan_post($p,$engine);
        if($op==='scan'){wp_send_json_success($scan);}
        if($op!=='fix'){wp_send_json_error('Unknown action.',400);}
        if(!self::can_write($id)){wp_send_json_error('Corrections require permission to edit unfiltered HTML.',403);}
        if(self::input('hash')!==$scan['hash']){wp_send_json_error('Content changed. Rescan before fixing.',409);}
        $keys=explode(',',self::input('keys'));$selected=array_fill_keys($keys,true);$group=array();foreach($scan['rows'] as $row){if(isset($selected[$row['key']])&&$row['suggestion']!==''&&$row['priority']!=='Low'){$group[$row['field']][]=$row;}}
        if(!$group){wp_send_json_error('No applicable corrections.',400);}
        $data=array('ID'=>$id);$old=self::fields($p);$old_hash=self::hash_fields($old);
        $previous=get_post_meta($id,'_tanik_spell_checker_backup',true);
        if($previous&&(!self::valid_backup($previous)||!hash_equals($previous['after'],$old_hash))){wp_send_json_error('An existing undo backup conflicts with newer edits. No correction was made.',409);}
        foreach($group as $field=>$rows){usort($rows,function($a,$b){return $b['offset']<=>$a['offset'];});$s=$p->$field;foreach($rows as $r){$s=substr_replace($s,$r['suggestion'],$r['offset'],strlen($r['word']));}$data[$field]=$s;}
        $expected=self::hash_fields(array_merge($old,array_intersect_key($data,$old)));
        $baseline=$previous?$previous['fields']:$old;
        $backup=array('fields'=>$baseline,'before'=>self::hash_fields($baseline),'after'=>$expected,'legacy'=>$previous&&(!isset($previous['before'])||!empty($previous['legacy'])));
        if(!self::remember($id)||!self::save_backup($id,$backup)){wp_send_json_error('Could not verify undo backup. No correction was made.',500);}
        $fresh=get_post($id);
        if(!$fresh||!hash_equals($old_hash,self::hash_post($fresh))){if($previous){self::save_backup($id,$previous);}else{delete_post_meta($id,'_tanik_spell_checker_backup');self::forget($id);}wp_send_json_error('Content changed before correction. Rescan.',409);}
        $result=self::update($data);$new=get_post($id);
        if(is_wp_error($result)||!$new||!hash_equals($expected,self::hash_post($new))){
            if($new&&hash_equals($old_hash,self::hash_post($new))){if($previous){self::save_backup($id,$previous);}else{delete_post_meta($id,'_tanik_spell_checker_backup');self::forget($id);}}
            wp_send_json_error('Correction could not be verified. Check content and retained backup before retrying.',409);
        }
        wp_send_json_success(self::scan_post($new,$engine));
    }
}
Tanik_Spell_Checker_Admin::init();
