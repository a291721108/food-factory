<?php
namespace App\Services\Biscuit;

use App\Models\Biscuit\{ProductionBatch,ProductionInput,StockBatch,QualityInspection};
use Illuminate\Support\Facades\Storage;

/** Read only the exact stored relationships. No inference by date, name or current SKU. */
final class TraceSources
{
    public function validInput(ProductionInput $i): bool
    {
        $s=$i->stock;$a=$i->inbound;
        return $s&&$a&&$s->snapshot_version===1&&$s->status===1&&$a->snapshot_version===1&&$a->status===1&&
            $s->source_type===1&&in_array($i->stage,[1,2,3],true)&&$s->type===($i->stage===3?4:1)&&
            $a->material_type===($i->stage===3?2:1)&&
            (string)$s->source_id===(string)$i->inbound_id&&(string)$i->inbound_id===(string)$a->id&&
            (string)$s->material_id===(string)$i->material_id&&(string)$a->material_id===(string)$i->material_id&&
            $s->lot_no===$i->lot_no&&$s->base_unit===$i->base_unit&&$a->base_unit===$i->base_unit&&
            $s->produced_on===$a->manufactured_on&&$s->expires_on===$a->expires_on;
    }
    public function load(ProductionBatch $b): ProductionBatch
    {return $b->loadMissing(['inputs.inbound','inputs.stock','stock']);}

    public function structural(ProductionBatch $b,?StockBatch $s): bool
    {
        return $s&&$b->snapshot_version===1&&$b->status===1&&$b->packed_pieces>0&&$b->packed_pieces<=$b->good_pieces&&
            $s->snapshot_version===1&&$s->status===1&&$s->type===3&&$s->source_type===2&&$s->base_unit==='pcs'&&
            (string)$s->source_id===(string)$b->id&&(string)$s->product_id===(string)$b->product_id&&
            $s->in_piece_count===$b->packed_pieces&&$s->stocked_date===$b->stocked_on&&$s->produced_on===$b->produced_on&&$s->expires_on===$b->expires_on&&
            $b->produced_on&&$b->expires_on&&$b->expires_on>=$b->produced_on&&($b->process_data['released']??false)===true;
    }
    /** Approved public DTO; excludes measurements, quantities, customer, stock and operator data by construction. */
    public function publicData(ProductionBatch $b,bool $recipe=false,bool $manufacturer=false): array
    {
        $this->load($b);$rows=[];$unknown=false;
        foreach($b->inputs as $i){
            if(!in_array($i->stage,[1,2],true))continue;
            $valid=$this->validInput($i);
            $a=$valid?$i->inbound:null;
            $key=$i->stage.'|'.$i->material_id.'|'.($valid?$a->id:'unknown-'.$i->id);
            if(!$valid||!$a->manufactured_on||!$a->supplier_batch_no)$unknown=true;
            $rows[$key]=['stage'=>$i->stage,'name'=>$i->material_name,'manufactured_on'=>$a?->manufactured_on,
                'batch_no'=>$a?->supplier_batch_no,'manufacturer'=>$manufacturer?$a?->manufacturer_name:null,'known'=>(bool)$valid];
        }
        // Incomplete stages, or missing evidence, are reported rather than reconstructed.
        $groups=collect($b->process_data['groups']??[]);
        $seen=$b->inputs->groupBy('weigh_key');
        foreach($groups as $g)if(in_array($g['kind']??null,['first','second'],true)&&!$seen->has($g['key']??''))$unknown=true;
        if(!$b->inputs->contains(fn($i)=>$i->stage===1)||!$b->inputs->contains(fn($i)=>$i->stage===2))$unknown=true;
        ksort($rows,SORT_STRING);
        return ['name'=>$b->product_name,'weight_g'=>$b->piece_weight_g,'sku'=>$b->sku_code,'flavor'=>$b->flavor,
            'recipe'=>$recipe?$b->recipe_code:null,'batch_no'=>$b->batch_no,'produced_on'=>$b->produced_on,'expires_on'=>$b->expires_on,
            'sources'=>array_values($rows),'unknown'=>$unknown];
    }
    public static function fingerprint(array $data): string
    {return hash('sha256',json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));}

    public function inspections(ProductionBatch $b)
    {
        $stockId=$b->stock?->id;
        return QualityInspection::where(fn($q)=>$q->where('production_id',$b->id)->when($stockId,fn($x)=>$x->orWhere('stock_id',$stockId)))->orderBy('id')->get();
    }
    public function validShipmentGroup(ProductionBatch $b,$rows): bool
    {
        $sh=$rows->first()?->shipment;
        $stock=$b->stock;
        return $sh&&$stock&&$sh->snapshot_version===1&&$sh->shipment_kind===1&&in_array($sh->status,[1,2],true)&&
            $rows->every(fn($i)=>(string)$i->production_id===(string)$b->id&&(string)$i->stock_id===(string)$stock->id&&
                (string)$i->product_id===(string)$b->product_id&&$i->piece_count>0);
    }
    public function qualityMatches(ProductionBatch $b,$q): bool
    {
        return (!$q->production_id||(string)$q->production_id===(string)$b->id)&&(!$q->stock_id||(string)$q->stock_id===(string)($b->stock?->id))&&
            ((string)$q->production_id===(string)$b->id||($b->stock&&(string)$q->stock_id===(string)$b->stock->id));
    }
    public function qualityData($q): array
    {return ['date'=>$q->inspection_date,'result'=>$q->result];}

    /** Private assets associated with this batch only. Map keys do not contain filesystem paths. */
    public function assets(ProductionBatch $b): array
    {
        $this->load($b);$assets=[];$groups=collect($b->process_data['groups']??[])->keyBy('key');
        $labels=['baked'=>'小圆饼干出炉','reweighed'=>'小圆饼干复称','output'=>'压缩饼干产出','packaging'=>'包装记录'];
        foreach($b->photo_groups??[] as $group=>$e){
            if(!is_string($group)||!preg_match('/^[a-z0-9-]+$/D',$group))continue;
            $g=$groups->get($group);
            $label=$labels[$group]??($g?((['first'=>'初次投料','crush'=>'碎料投料','second'=>'二次追加原料','pack'=>'包装领用'][$g['kind']??'']??'工作记录').' 第'.($g['round_no']??'—').'次 · '.($g['material_name']??'')):'工作记录');
            foreach($e['paths']??[] as $idx=>$path)if(is_numeric($idx)&&is_string($path)&&preg_match('#^biscuit/production/photos/[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$#iD',$path)){
                $id='p-'.$group.'-'.$idx;
                $assets[$id]=['path'=>$path,'label'=>$label.' · 照片'.((int)$idx+1),'kind'=>'work','public_label'=>($labels[$group]??((['first'=>'初次投料','crush'=>'小圆碎料投料','second'=>'二次追加原料','pack'=>'包装记录'][$g['kind']??'']??'生产工作记录').' · 第'.($g['round_no']??'—').'次')).' · 照片'.((int)$idx+1),'route'=>['biscuit.production.photo',[$b->id,$group,$idx]]];
            }
        }
        foreach($b->inputs as $i){
            if(!$this->validInput($i)||!in_array($i->stage,[1,2],true))continue;
            $a=$i->inbound;
            foreach($a->photo_paths??[] as $idx=>$path)if(is_numeric($idx)&&is_string($path)&&preg_match('#^biscuit/inbound/photos/[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$#iD',$path)){
                $id='i-'.$a->id.'-'.$idx;
                $assets[$id]=['path'=>$path,'label'=>$i->material_name.' · '.($a->supplier_batch_no??'批号未登记').' · 照片'.((int)$idx+1),'kind'=>'raw','public_label'=>$i->material_name.' · 原料生产日期 '.($a->manufactured_on??'待核验').' · 批号 '.($a->supplier_batch_no??'未登记').' · 照片'.((int)$idx+1),'route'=>['biscuit.inbound.photo',[$a->id,$idx]]];
            }
        }
        return $assets;
    }
    public static function assetHash(array $asset): ?string
    {
        $disk=Storage::disk('local');$path=$asset['path'];
        if(!$disk->exists($path)||$disk->size($path)>12*1024*1024)return null;
        $hash=@hash_file('sha256',$disk->path($path));
        return is_string($hash)?$hash:null;
    }
    public static function imageReady(): bool
    {return function_exists('imagecreatefromstring')&&function_exists('imagejpeg')&&function_exists('imagecreatetruecolor')&&function_exists('imagecopyresampled');}
    /** Never publish source bytes, metadata, path or report attachments. Re-encode pixels only. */
    public static function jpeg(array $asset,string $expectedHash): ?string
    {
        if(!self::imageReady())return null;
        $disk=Storage::disk('local');if(!$disk->exists($asset['path'])||$disk->size($asset['path'])>12*1024*1024)return null;
        $bytes=$disk->get($asset['path']);
        if(!is_string($bytes)||strlen($bytes)>12*1024*1024||!hash_equals($expectedHash,hash('sha256',$bytes)))return null;
        $info=@getimagesizefromstring($bytes);
        if(!$info||$info[0]<1||$info[1]<1||$info[0]*$info[1]>16000000||!in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true))return null;
        $src=@imagecreatefromstring($bytes);if(!$src)return null;
        $scale=min(1,1600/max($info[0],$info[1]));$w=max(1,(int)round($info[0]*$scale));$h=max(1,(int)round($info[1]*$scale));
        $dst=imagecreatetruecolor($w,$h);
        if(!$dst){imagedestroy($src);return null;}
        imagefill($dst,0,0,imagecolorallocate($dst,255,255,255));
        imagecopyresampled($dst,$src,0,0,0,0,$w,$h,$info[0],$info[1]);
        ob_start();$ok=imagejpeg($dst,null,85);$result=ob_get_clean();
        imagedestroy($src);imagedestroy($dst);
        return $ok&&is_string($result)?$result:null;
    }
    /** Active code does not imply in-stock, unexpired, safe or authentic. */
    public function publicResult(string $code): array
    {
        $unit=\App\Models\Biscuit\ProductUnit::with('production.stock')->where('trace_code',$code)->first();
        if(!$unit)return ['state'=>'missing'];
        if($unit->status===2)return ['state'=>'void'];
        if($unit->status!==1)return ['state'=>'pending'];
        $b=$unit->production;$s=$b?->stock;
        if(!$b||!$this->structural($b,$s)||$unit->current_slot!==$unit->piece_no||$unit->print_count<1||!$unit->activated_at||$unit->piece_no<1||$unit->piece_no>$b->packed_pieces||
            (string)$unit->stock_id!==(string)$s->id||(string)$unit->product_id!==(string)$b->product_id)return ['state'=>'unverified'];
        $pub=$b->trace_publication??[];
        if(!($pub['enabled']??false))return ['state'=>'unpublished'];
        $data=$this->publicData($b,(bool)($pub['recipe']??false),(bool)($pub['manufacturer']??false));
        if(!is_string($pub['data_hash']??null)||!hash_equals($pub['data_hash'],self::fingerprint($data)))return ['state'=>'unpublished'];
        $inspections=$this->inspections($b);$quality=[];
        foreach($inspections as $q){
            $safe=$this->qualityData($q);
            if($this->qualityMatches($b,$q)&&isset($pub['quality'][$q->id])&&hash_equals((string)$pub['quality'][$q->id],self::fingerprint($safe)))$quality[]=$safe;
        }
        $qualityWarning=$s->quality_status!==1||$inspections->contains(fn($q)=>$q->result!==1||!$this->qualityMatches($b,$q));
        $photos=[];
        foreach($this->assets($b) as $key=>$asset)if(isset($pub['photos'][$key])&&self::imageReady())$photos[$key]=['label'=>$asset['public_label'],'kind'=>$asset['kind']];
        return ['state'=>'active','code'=>$unit->trace_code,'info'=>$data,'quality'=>$quality,'photos'=>$photos,
            'expired'=>$b->expires_on<now()->toDateString(),'quality_warning'=>$qualityWarning];
    }
}
