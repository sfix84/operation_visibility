<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service zum Abrufen von SERP-Daten von DataForSEO
 * Dieser Service kümmert sich um die Kommunikation mit der API
 */
class DataForSeoService
{
    // API Zugangsdaten - später in .env auslagern!
    private string $login;
    private string $password;
    private string $baseUrl;
    
    public function __construct()
    {
        // Hole Zugangsdaten aus .env Datei
        $this->login = config('services.dataforseo.login');
        $this->password = config('services.dataforseo.password');
        
        // Für Tests: Sandbox nutzen (kostenlos!)
        // Für Production: 'https://api.dataforseo.com/v3'
        $this->baseUrl = config('services.dataforseo.sandbox', true) 
            ? 'https://sandbox.dataforseo.com/v3'
            : 'https://api.dataforseo.com/v3';
    }
    
    /**
     * SCHRITT 1: Task erstellen - "Bitte hole mir Rankings!"
     * 
     * @param string $keyword Das Keyword für das wir Rankings wollen
     * @param int $locationCode Standort (z.B. 2276 für Deutschland)
     * @param string $languageCode Sprache (z.B. 'de')
     * @return string|null Die Task-ID oder null bei Fehler
     */
    public function createSerpTask(
        string $keyword, 
        int $locationCode = 2276,  // 2276 = Deutschland
        string $languageCode = 'de'
    ): ?string 
    {
        try {
            // Das ist die URL für Google Organic SERP
            $endpoint = '/serp/google/organic/task_post';
            
            // POST-Daten: Was wollen wir von der API?
            $postData = [
                [
                    'keyword' => $keyword,
                    'location_code' => $locationCode,
                    'language_code' => $languageCode,
                    'depth' => 100,  // Top 100 Ergebnisse holen
                ]
            ];
            
            // HTTP Request abschicken
            $response = Http::withBasicAuth($this->login, $this->password)
                ->post($this->baseUrl . $endpoint, $postData);
            
            // Prüfen ob erfolgreich
            if ($response->successful()) {
                $data = $response->json();
                
                // Die Task-ID wird in der Response zurückgegeben
                // Diese ID brauchen wir später, um die Ergebnisse abzuholen!
                $taskId = $data['tasks'][0]['id'] ?? null;
                
                Log::info('SERP Task erstellt', [
                    'keyword' => $keyword,
                    'task_id' => $taskId
                ]);
                
                return $taskId;
            }
            
            // Fehlerfall: Loggen was schief ging
            Log::error('SERP Task Fehler', [
                'status' => $response->status(),
                'response' => $response->body()
            ]);
            
            return null;
            
        } catch (\Exception $e) {
            Log::error('Exception beim SERP Task', [
                'message' => $e->getMessage()
            ]);
            return null;
        }
    }
    
    /**
     * SCHRITT 2: Ergebnisse abholen - "Sind die Daten fertig?"
     * 
     * @param string $taskId Die ID vom ersten Schritt
     * @return array|null Die Rankings oder null bei Fehler
     */
    public function getSerpResults(string $taskId): ?array
    {
        try {
            // Die URL zum Abholen der Ergebnisse
            $endpoint = "/serp/google/organic/task_get/advanced/{$taskId}";
            
            // GET Request - wir holen nur Daten ab, schicken keine
            $response = Http::withBasicAuth($this->login, $this->password)
                ->get($this->baseUrl . $endpoint);
            
            if ($response->successful()) {
                $data = $response->json();
                
                // Die Rankings sind in tasks[0].result[0].items
                $items = $data['tasks'][0]['result'][0]['items'] ?? [];
                
                Log::info('SERP Results abgeholt', [
                    'task_id' => $taskId,
                    'anzahl_results' => count($items)
                ]);
                
                return $items;
            }
            
            Log::error('SERP Results Fehler', [
                'status' => $response->status(),
                'response' => $response->body()
            ]);
            
            return null;
            
        } catch (\Exception $e) {
            Log::error('Exception beim SERP Results', [
                'message' => $e->getMessage()
            ]);
            return null;
        }
    }
    
    /**
     * KOMBI-METHODE: Task erstellen UND Ergebnisse holen
     * Achtung: In Production solltest du zwischen Schritt 1 und 2 warten!
     * Für die Sandbox geht es sofort, weil die Daten Dummy-Daten sind.
     * 
     * @param string $keyword
     * @param int $locationCode
     * @param string $languageCode
     * @return array|null
     */
    public function getSerpData(
        string $keyword, 
        int $locationCode = 2276,
        string $languageCode = 'de'
    ): ?array 
    {
        // Schritt 1: Task erstellen
        $taskId = $this->createSerpTask($keyword, $locationCode, $languageCode);
        
        if (!$taskId) {
            return null;
        }
        
        // In der Sandbox können wir sofort die Ergebnisse holen
        // In Production: Hier solltest du warten oder einen Job nutzen!
        sleep(2);  // Kurz warten (nur für Sandbox eigentlich unnötig)
        
        // Schritt 2: Ergebnisse holen
        return $this->getSerpResults($taskId);
    }
}