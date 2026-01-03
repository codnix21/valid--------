<div class="container mx-auto p-6 max-w-4xl">
    <div class="bg-white shadow-md rounded-lg p-6">
        <h1 class="text-2xl font-bold mb-6 text-gray-800">Валидация ФИО клиента</h1>
        
        <!-- Поле ФИО -->
        <div class="mb-4">
            <label class="block text-gray-700 font-semibold mb-2">Данные ФИО:</label>
            <input type="text" 
                   wire:model="fioData" 
                   readonly 
                   class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50">
        </div>
        
        <!-- Кнопки -->
        <div class="flex space-x-4 mb-6">
            <button wire:click="getData" 
                    wire:loading.attr="disabled"
                    class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md disabled:opacity-50">
                <span wire:loading.remove>Получить данные</span>
                <span wire:loading>Загрузка...</span>
            </button>
            
            <button wire:click="validateData" 
                    class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-md">
                Отправить результат теста
            </button>
        </div>
        
        <!-- Результат валидации -->
        @if($validationResult)
        <div class="mb-6 p-4 rounded-md {{ str_contains($validationResult, 'содержит запрещенные') ? 'bg-red-100 border border-red-300' : 'bg-green-100 border border-green-300' }}">
            <span class="font-semibold {{ str_contains($validationResult, 'содержит запрещенные') ? 'text-red-800' : 'text-green-800' }}">
                {{ $validationResult }}
            </span>
        </div>
        @endif

        <!-- Сообщение об ошибке -->
        @if(session('error'))
        <div class="mb-4 p-4 bg-red-100 border border-red-300 text-red-800 rounded-md">
            <div class="flex items-center">
                <span class="text-2xl mr-2">❌</span>
                <div class="flex-1">
                    <strong>Ошибка:</strong>
                    <p class="text-sm mt-2">{{ session('error') }}</p>
                </div>
            </div>
        </div>
        @endif

        <!-- Сообщение о результатах -->
        @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 border border-green-300 text-green-800 rounded-md">
            <div class="flex items-center">
                <span class="text-2xl mr-2">✅</span>
                <div class="flex-1">
                    <strong>{{ session('success') }}</strong>
                    <p class="text-sm mt-2">Файл обновлен: {{ session('fileName', 'ТестКейс.docx') }}</p>
                    <p class="text-xs mt-1 text-gray-600">Откройте файл из папки storage/app для просмотра</p>
                </div>
            </div>
        </div>
        @endif
        
    </div>
</div>