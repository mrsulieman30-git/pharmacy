<?php

namespace App\Http\Controllers;

use App\Services\AiService;
use Illuminate\Http\Request;
use App\Models\Drug;
use App\Models\Lot;

class AiController extends Controller
{
    protected $ai;

    public function __construct(AiService $ai)
    {
        $this->ai = $ai;
    }

    public function checkInteraction(Request $request)
    {
        $request->validate(['drugs' => 'required|array']);
        $warning = $this->ai->checkDrugInteraction($request->drugs);
        return response()->json(['warning' => $warning]);
    }

    public function processDrugBox(Request $request)
    {
        $request->validate(['ocr_text' => 'required|string']);
        
        $data = $this->ai->parseDrugBoxText($request->ocr_text);
        
        // Find existing medicine by brand or generic name
        $existing = null;
        if (!empty($data['brand_name'])) {
            $existing = Drug::where('brand', 'LIKE', '%' . $data['brand_name'] . '%')
                            ->orWhere('name', 'LIKE', '%' . $data['brand_name'] . '%')
                            ->first();
        }

        if (!$existing && !empty($data['generic_name'])) {
            $existing = Drug::where('generic_name', 'LIKE', '%' . $data['generic_name'] . '%')->first();
        }

        return response()->json([
            'extracted' => $data,
            'exists_in_db' => $existing ? true : false,
            'existing_drug_id' => $existing ? $existing->id : null,
            'message' => $existing 
                ? 'Drug found in database. Proceed to add new lot.' 
                : 'New drug detected. Review extracted data before saving.'
        ]);
    }

    public function processLeaflet(Request $request)
    {
        $request->validate([
            'ocr_text' => 'required|string',
            'drug_id' => 'required|exists:drugs,id'
        ]);

        $info = $this->ai->extractLeafletInfo($request->ocr_text);
        
        $drug = Drug::find($request->drug_id);
        $drug->ai_leaflet_text = $info;
        $drug->save();

        return response()->json(['message' => 'Leaflet info saved successfully', 'info' => $info]);
    }

    public function chatbot(Request $request)
    {
        $request->validate(['message' => 'required|string', 'history' => 'array']);
        
        $history = $request->input('history', []);
        $reply = $this->ai->chatWithVisitor($request->message, $history);
        
        return response()->json(['reply' => $reply]);
    }
}
