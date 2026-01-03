<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\TemplateProcessor;

class FioValidator extends Component
{
    public $fioData = '';
    public $validationResult = '';
    public $isLoading = false;

    public function getData()
    {
        $this->isLoading = true;
        
        try {
            $response = Http::timeout(10)->get('http://localhost:4444/TransferSimulator/fullName');
            
            if ($response->successful()) {
                $data = $response->json();
                $this->fioData = $data['value'] ?? 'Данные не получены';
                $this->validationResult = '';
            } else {
                $this->fioData = 'Ошибка API: ' . $response->status();
            }
        } catch (\Exception $e) {
            $this->fioData = 'Ошибка соединения с API';
        }
        
        $this->isLoading = false;
    }

    public function validateData()
    {
        if (empty($this->fioData)) {
            $this->validationResult = 'Сначала получите данные';
            return;
        }

        $forbiddenChars = str_split('@#№$;%:^?&*()/|\\+=-');
        
        $hasForbidden = false;
        foreach ($forbiddenChars as $char) {
            if (str_contains($this->fioData, $char)) {
                $hasForbidden = true;
                break;
            }
        }
        
        $this->validationResult = $hasForbidden ? 
            'ФИО содержит запрещенные символы' : 'ФИО не содержит запрещенные символы';

        // Заполняем существующий Word файл данными
        $this->createResultsFile($hasForbidden);
    }

    private function createResultsFile($hasForbidden = null)
    {
        try {
            $fileName = 'ТестКейс.docx';
            $filePath = storage_path('app/' . $fileName);
            $tempFilePath = storage_path('app/' . 'temp_' . uniqid() . '.docx');
            
            // Проверяем существование файла
            if (!file_exists($filePath)) {
                throw new \Exception('Файл ТестКейс.docx не найден в storage/app');
            }
            
            // Проверяем, не открыт ли файл (проверка на возможность записи)
            if (!is_writable($filePath)) {
                throw new \Exception('Файл ТестКейс.docx открыт в другой программе или нет прав на запись');
            }
            
            // Загружаем существующий документ
            $phpWord = IOFactory::load($filePath);
            
            // Получаем все секции документа
            $sections = $phpWord->getSections();
            
            // Ищем таблицу в документе
            $table = null;
            $section = null;
            
            foreach ($sections as $sec) {
                try {
                    $reflection = new \ReflectionClass($sec);
                    if ($reflection->hasMethod('getElements')) {
                        $elements = $sec->getElements();
                        foreach ($elements as $element) {
                            if ($element instanceof \PhpOffice\PhpWord\Element\Table) {
                                $table = $element;
                                $section = $sec;
                                break 2; // Выходим из обоих циклов
                            }
                        }
                    }
                } catch (\Exception $e) {
                    // Продолжаем поиск
                }
            }
            
            // Если таблица не найдена, используем последнюю секцию и создаем таблицу
            if (!$table) {
                if (!empty($sections)) {
                    $section = end($sections);
                } else {
                    $section = $phpWord->addSection();
                }
                $table = $section->addTable();
            }
            
            // Очищаем данные от потенциально опасных XML-символов
            $safeFioData = str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $this->fioData);
            
            // Определяем результат проверки
            // Если $hasForbidden не передан, определяем из validationResult
            if ($hasForbidden === null) {
                $hasForbidden = str_contains($this->validationResult, 'содержит запрещенные');
            }
            $resultText = $hasForbidden ? 'Не успешно' : 'Успешно';
            $resultColor = $hasForbidden ? 'AA0000' : '00AA00';
            
            // Добавляем строку с данными в таблицу
            $table->addRow();
            $table->addCell(3000)->addText($safeFioData, ['name' => 'Times New Roman']);
            $forbiddenCharsText = str_replace('&', '&amp;', 'Проверить ФИО на запрещенные символы @#№$;%:^?&*()/|\\+=-');
            $table->addCell(3500)->addText($forbiddenCharsText, ['name' => 'Times New Roman']);
            $table->addCell(3500)->addText('ФИО не содержит запрещенных символов', ['name' => 'Times New Roman']);
            $table->addCell(3000)->addText($resultText, ['bold' => true, 'color' => $resultColor, 'name' => 'Times New Roman']);
            
            // Сохраняем во временный файл сначала
            $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
            $objWriter->save($tempFilePath);
            
            // Проверяем, что временный файл создан
            if (!file_exists($tempFilePath)) {
                throw new \Exception('Не удалось создать временный файл');
            }
            
            // Заменяем оригинальный файл временным
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            rename($tempFilePath, $filePath);
            
            // Проверяем, что файл обновлен
            if (!file_exists($filePath)) {
                throw new \Exception('Не удалось сохранить файл');
            }
            
            session()->flash('success', '✅ Результаты сохранены в Word файл!');
            session()->flash('fileName', $fileName);
            session()->flash('filePath', $filePath);
        } catch (\Exception $e) {
            // Удаляем временный файл, если он был создан
            if (isset($tempFilePath) && file_exists($tempFilePath)) {
                @unlink($tempFilePath);
            }
            session()->flash('error', 'Ошибка при сохранении файла: ' . $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.fio-validator');
    }
}