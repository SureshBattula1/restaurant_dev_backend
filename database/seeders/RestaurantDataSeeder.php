<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MenuItem;
use App\Models\MenuItemVariant;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\ItemQuantity;
use App\Models\Location;
use App\Models\StockLocation;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class RestaurantDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Creates 100+ food items and 100+ raw materials with recipes
     */
    public function run(): void
    {
        DB::transaction(function () {
            // Get or create location (use first location or create default)
            $location = Location::first();
            if (!$location) {
                $location = Location::create([
                    'name' => 'Main Restaurant',
                    'code' => 'MAIN',
                    'address' => '123 Restaurant Street',
                    'phone' => '+91-1234567890',
                    'email' => 'info@restaurant.com',
                    'status' => 'active',
                ]);
            }

            // Create categories for menu items (food items)
            $menuCategories = $this->createMenuCategories();
            
            // Create categories for raw materials
            $rawMaterialCategories = $this->createRawMaterialCategories();
            
            // Create 100+ raw materials (ingredients)
            $rawMaterials = $this->createRawMaterials($rawMaterialCategories);
            
            // Create 100+ food items (menu items)
            $menuItems = $this->createMenuItems($menuCategories);
            
            // Create variants for menu items
            $this->createVariants($menuItems);
            
            // Assign menu items to all locations (for POS and menu card)
            $this->assignMenuItemsToLocations($menuItems);
            
            // NOTE: Recipes feature disabled – skip creating recipes
            
            // Create initial stock quantities for raw materials
            $this->createStockQuantities($rawMaterials, $location->id);
            
            $this->command->info('✅ Created ' . count($menuItems) . ' food items (menu items)');
            $this->command->info('✅ Created ' . count($rawMaterials) . ' raw materials (ingredients)');
            $this->command->info('✅ Created stock quantities (recipes skipped)');
        });
    }

    private function createMenuCategories(): array
    {
        $categories = [
            ['name' => 'Appetizers', 'slug' => 'appetizers', 'description' => 'Starters and appetizers'],
            ['name' => 'Soups', 'slug' => 'soups', 'description' => 'Hot and cold soups'],
            ['name' => 'Salads', 'slug' => 'salads', 'description' => 'Fresh salads'],
            ['name' => 'Main Course', 'slug' => 'main-course', 'description' => 'Main dishes'],
            ['name' => 'Rice & Biryani', 'slug' => 'rice-biryani', 'description' => 'Rice dishes and biryanis'],
            ['name' => 'Breads', 'slug' => 'breads', 'description' => 'Indian breads'],
            ['name' => 'Curries', 'slug' => 'curries', 'description' => 'Curry dishes'],
            ['name' => 'Tandoori', 'slug' => 'tandoori', 'description' => 'Tandoori items'],
            ['name' => 'Desserts', 'slug' => 'desserts', 'description' => 'Sweet dishes'],
            ['name' => 'Beverages', 'slug' => 'beverages', 'description' => 'Drinks and beverages'],
            ['name' => 'Snacks', 'slug' => 'snacks', 'description' => 'Quick snacks'],
            ['name' => 'Breakfast', 'slug' => 'breakfast', 'description' => 'Breakfast items'],
        ];

        $created = [];
        foreach ($categories as $cat) {
            $created[] = ItemCategory::firstOrCreate(
                ['slug' => $cat['slug']],
                $cat
            );
        }

        return $created;
    }

    private function createRawMaterialCategories(): array
    {
        $categories = [
            ['name' => 'Grains & Pulses', 'slug' => 'grains-pulses', 'description' => 'Rice, wheat, lentils'],
            ['name' => 'Vegetables', 'slug' => 'vegetables', 'description' => 'Fresh vegetables'],
            ['name' => 'Spices', 'slug' => 'spices', 'description' => 'Spices and masalas'],
            ['name' => 'Dairy', 'slug' => 'dairy', 'description' => 'Milk, cheese, butter'],
            ['name' => 'Meat & Poultry', 'slug' => 'meat-poultry', 'description' => 'Chicken, mutton, fish'],
            ['name' => 'Oils & Fats', 'slug' => 'oils-fats', 'description' => 'Cooking oils and ghee'],
            ['name' => 'Condiments', 'slug' => 'condiments', 'description' => 'Sauces and condiments'],
            ['name' => 'Beverages', 'slug' => 'beverages-raw', 'description' => 'Beverage ingredients'],
            ['name' => 'Fruits', 'slug' => 'fruits', 'description' => 'Fresh fruits'],
            ['name' => 'Nuts & Dry Fruits', 'slug' => 'nuts-dry-fruits', 'description' => 'Nuts and dry fruits'],
        ];

        $created = [];
        foreach ($categories as $cat) {
            $created[] = ItemCategory::firstOrCreate(
                ['slug' => $cat['slug']],
                $cat
            );
        }

        return $created;
    }

    private function createRawMaterials(array $categories): array
    {
        $rawMaterials = [];

        // Grains & Pulses
        $grainsCategory = collect($categories)->firstWhere('slug', 'grains-pulses');
        $grains = [
            ['Rice Basmati', 'kg', 80.00, 'RM-RICE-BAS-001'],
            ['Rice Sona Masuri', 'kg', 60.00, 'RM-RICE-SON-001'],
            ['Wheat Flour', 'kg', 45.00, 'RM-WHEAT-FLR-001'],
            ['Maida', 'kg', 50.00, 'RM-MAIDA-001'],
            ['Besan', 'kg', 70.00, 'RM-BESAN-001'],
            ['Toor Dal', 'kg', 120.00, 'RM-TOOR-DAL-001'],
            ['Moong Dal', 'kg', 110.00, 'RM-MOONG-DAL-001'],
            ['Chana Dal', 'kg', 100.00, 'RM-CHANA-DAL-001'],
            ['Urad Dal', 'kg', 130.00, 'RM-URAD-DAL-001'],
            ['Rajma', 'kg', 140.00, 'RM-RAJMA-001'],
        ];

        // Vegetables
        $vegCategory = collect($categories)->firstWhere('slug', 'vegetables');
        $vegetables = [
            ['Onion', 'kg', 35.00, 'RM-ONION-001'],
            ['Tomato', 'kg', 45.00, 'RM-TOMATO-001'],
            ['Potato', 'kg', 30.00, 'RM-POTATO-001'],
            ['Capsicum', 'kg', 60.00, 'RM-CAPSICUM-001'],
            ['Cauliflower', 'kg', 40.00, 'RM-CAULI-001'],
            ['Cabbage', 'kg', 25.00, 'RM-CABBAGE-001'],
            ['Carrot', 'kg', 50.00, 'RM-CARROT-001'],
            ['Beans', 'kg', 70.00, 'RM-BEANS-001'],
            ['Peas', 'kg', 80.00, 'RM-PEAS-001'],
            ['Brinjal', 'kg', 40.00, 'RM-BRINJAL-001'],
            ['Okra', 'kg', 60.00, 'RM-OKRA-001'],
            ['Spinach', 'kg', 30.00, 'RM-SPINACH-001'],
            ['Coriander Leaves', 'kg', 100.00, 'RM-CORIANDER-001'],
            ['Mint Leaves', 'kg', 120.00, 'RM-MINT-001'],
            ['Ginger', 'kg', 200.00, 'RM-GINGER-001'],
            ['Garlic', 'kg', 150.00, 'RM-GARLIC-001'],
            ['Green Chilli', 'kg', 120.00, 'RM-GCHILLI-001'],
            ['Lemon', 'kg', 60.00, 'RM-LEMON-001'],
            ['Cucumber', 'kg', 40.00, 'RM-CUCUMBER-001'],
            ['Radish', 'kg', 35.00, 'RM-RADISH-001'],
            ['Bottle Gourd', 'kg', 30.00, 'RM-BOTTLEGOURD-001'],
            ['Ridge Gourd', 'kg', 35.00, 'RM-RIDGEGOURD-001'],
            ['Bitter Gourd', 'kg', 40.00, 'RM-BITTERGOURD-001'],
            ['Pumpkin', 'kg', 25.00, 'RM-PUMPKIN-VEG-001'],
            ['Zucchini', 'kg', 50.00, 'RM-ZUCCHINI-001'],
            ['Broccoli', 'kg', 80.00, 'RM-BROCCOLI-001'],
            ['Bell Pepper Red', 'kg', 100.00, 'RM-BELLPEPPER-R-001'],
            ['Bell Pepper Yellow', 'kg', 100.00, 'RM-BELLPEPPER-Y-001'],
            ['Mushroom', 'kg', 150.00, 'RM-MUSHROOM-001'],
            ['Corn', 'kg', 40.00, 'RM-CORN-001'],
            ['Beetroot', 'kg', 45.00, 'RM-BEETROOT-001'],
            ['Turnip', 'kg', 30.00, 'RM-TURNIP-001'],
            ['Drumstick', 'kg', 60.00, 'RM-DRUMSTICK-001'],
            ['Yam', 'kg', 50.00, 'RM-YAM-001'],
            ['Sweet Potato', 'kg', 40.00, 'RM-SWEETPOTATO-001'],
        ];

        // Spices
        $spicesCategory = collect($categories)->firstWhere('slug', 'spices');
        $spices = [
            ['Turmeric Powder', 'kg', 300.00, 'RM-TURMERIC-001'],
            ['Red Chilli Powder', 'kg', 400.00, 'RM-RCHILLI-001'],
            ['Coriander Powder', 'kg', 350.00, 'RM-CORIANDER-POW-001'],
            ['Cumin Seeds', 'kg', 500.00, 'RM-CUMIN-001'],
            ['Mustard Seeds', 'kg', 450.00, 'RM-MUSTARD-001'],
            ['Fenugreek Seeds', 'kg', 600.00, 'RM-FENUGREEK-001'],
            ['Cinnamon', 'kg', 800.00, 'RM-CINNAMON-001'],
            ['Cardamom', 'kg', 2000.00, 'RM-CARDAMOM-001'],
            ['Cloves', 'kg', 1500.00, 'RM-CLOVES-001'],
            ['Black Pepper', 'kg', 1000.00, 'RM-PEPPER-001'],
            ['Bay Leaves', 'kg', 700.00, 'RM-BAYLEAVES-001'],
            ['Star Anise', 'kg', 1200.00, 'RM-STARANISE-001'],
            ['Garam Masala', 'kg', 1500.00, 'RM-GARAM-001'],
            ['Chaat Masala', 'kg', 400.00, 'RM-CHAAT-001'],
            ['Salt', 'kg', 25.00, 'RM-SALT-001'],
            ['Sugar', 'kg', 50.00, 'RM-SUGAR-001'],
            ['Black Salt', 'kg', 80.00, 'RM-BSALT-001'],
            ['Asafoetida', 'kg', 3000.00, 'RM-ASAFOETIDA-001'],
            ['Curry Leaves', 'kg', 200.00, 'RM-CURRYLEAVES-001'],
            ['Dry Red Chilli', 'kg', 500.00, 'RM-DRYCHILLI-001'],
            ['Fennel Seeds', 'kg', 550.00, 'RM-FENNEL-001'],
            ['Nigella Seeds', 'kg', 600.00, 'RM-NIGELLA-001'],
            ['Carom Seeds', 'kg', 500.00, 'RM-CAROM-001'],
            ['Saffron', 'kg', 50000.00, 'RM-SAFFRON-001'],
            ['Mace', 'kg', 2500.00, 'RM-MACE-001'],
            ['Nutmeg', 'kg', 1800.00, 'RM-NUTMEG-001'],
            ['White Pepper', 'kg', 1200.00, 'RM-WPEPPER-001'],
            ['Paprika', 'kg', 450.00, 'RM-PAPRIKA-001'],
            ['Cayenne Pepper', 'kg', 500.00, 'RM-CAYENNE-001'],
        ];

        // Dairy
        $dairyCategory = collect($categories)->firstWhere('slug', 'dairy');
        $dairy = [
            ['Milk', 'liter', 60.00, 'RM-MILK-001'],
            ['Curd', 'kg', 80.00, 'RM-CURD-001'],
            ['Butter', 'kg', 500.00, 'RM-BUTTER-001'],
            ['Ghee', 'kg', 600.00, 'RM-GHEE-001'],
            ['Paneer', 'kg', 400.00, 'RM-PANEER-001'],
            ['Cream', 'liter', 200.00, 'RM-CREAM-001'],
            ['Cheese', 'kg', 450.00, 'RM-CHEESE-001'],
        ];

        // Meat & Poultry
        $meatCategory = collect($categories)->firstWhere('slug', 'meat-poultry');
        $meat = [
            ['Chicken', 'kg', 250.00, 'RM-CHICKEN-001'],
            ['Mutton', 'kg', 600.00, 'RM-MUTTON-001'],
            ['Fish', 'kg', 400.00, 'RM-FISH-001'],
            ['Prawns', 'kg', 500.00, 'RM-PRAWNS-001'],
            ['Eggs', 'dozen', 80.00, 'RM-EGGS-001'],
        ];

        // Oils & Fats
        $oilCategory = collect($categories)->firstWhere('slug', 'oils-fats');
        $oils = [
            ['Refined Oil', 'liter', 140.00, 'RM-OIL-REF-001'],
            ['Mustard Oil', 'liter', 160.00, 'RM-OIL-MUS-001'],
            ['Coconut Oil', 'liter', 200.00, 'RM-OIL-COC-001'],
            ['Sesame Oil', 'liter', 300.00, 'RM-OIL-SES-001'],
        ];

        // Condiments
        $condCategory = collect($categories)->firstWhere('slug', 'condiments');
        $condiments = [
            ['Tomato Ketchup', 'bottle', 80.00, 'RM-KETCHUP-001'],
            ['Soy Sauce', 'bottle', 120.00, 'RM-SOYSAUCE-001'],
            ['Vinegar', 'bottle', 60.00, 'RM-VINEGAR-001'],
            ['Tamarind', 'kg', 100.00, 'RM-TAMARIND-001'],
            ['Jaggery', 'kg', 70.00, 'RM-JAGGERY-001'],
        ];

        // Beverages
        $bevCategory = collect($categories)->firstWhere('slug', 'beverages-raw');
        $beverages = [
            ['Tea Leaves', 'kg', 300.00, 'RM-TEA-001'],
            ['Coffee Powder', 'kg', 500.00, 'RM-COFFEE-001'],
            ['Sugar Syrup', 'liter', 50.00, 'RM-SYRUP-001'],
            ['Lemon Juice', 'liter', 100.00, 'RM-LEMONJUICE-001'],
        ];

        // Fruits
        $fruitCategory = collect($categories)->firstWhere('slug', 'fruits');
        $fruits = [
            ['Banana', 'kg', 60.00, 'RM-BANANA-001'],
            ['Apple', 'kg', 150.00, 'RM-APPLE-001'],
            ['Orange', 'kg', 80.00, 'RM-ORANGE-001'],
            ['Mango', 'kg', 100.00, 'RM-MANGO-001'],
        ];

        // Nuts & Dry Fruits
        $nutsCategory = collect($categories)->firstWhere('slug', 'nuts-dry-fruits');
        $nuts = [
            ['Almonds', 'kg', 800.00, 'RM-ALMONDS-001'],
            ['Cashews', 'kg', 1000.00, 'RM-CASHEWS-001'],
            ['Raisins', 'kg', 400.00, 'RM-RAISINS-001'],
            ['Dates', 'kg', 300.00, 'RM-DATES-001'],
            ['Walnuts', 'kg', 900.00, 'RM-WALNUTS-001'],
            ['Pistachios', 'kg', 1200.00, 'RM-PISTACHIOS-001'],
            ['Peanuts', 'kg', 200.00, 'RM-PEANUTS-001'],
            ['Coconut', 'kg', 50.00, 'RM-COCONUT-001'],
            ['Sesame Seeds', 'kg', 300.00, 'RM-SESAME-001'],
            ['Poppy Seeds', 'kg', 500.00, 'RM-POPPY-001'],
            ['Sunflower Seeds', 'kg', 250.00, 'RM-SUNFLOWER-001'],
            ['Chia Seeds', 'kg', 600.00, 'RM-CHIA-001'],
            ['Flax Seeds', 'kg', 400.00, 'RM-FLAX-001'],
            ['Pumpkin Seeds', 'kg', 350.00, 'RM-PUMPKIN-001'],
            ['Dried Apricots', 'kg', 500.00, 'RM-APRICOTS-001'],
            ['Dried Figs', 'kg', 450.00, 'RM-FIGS-001'],
            ['Prunes', 'kg', 400.00, 'RM-PRUNES-001'],
        ];

        // Combine all raw materials
        $allMaterials = [
            ['items' => $grains, 'category' => $grainsCategory],
            ['items' => $vegetables, 'category' => $vegCategory],
            ['items' => $spices, 'category' => $spicesCategory],
            ['items' => $dairy, 'category' => $dairyCategory],
            ['items' => $meat, 'category' => $meatCategory],
            ['items' => $oils, 'category' => $oilCategory],
            ['items' => $condiments, 'category' => $condCategory],
            ['items' => $beverages, 'category' => $bevCategory],
            ['items' => $fruits, 'category' => $fruitCategory],
            ['items' => $nuts, 'category' => $nutsCategory],
        ];

        foreach ($allMaterials as $group) {
            foreach ($group['items'] as $material) {
                $rawMaterials[] = Item::firstOrCreate(
                    ['sku' => $material[3]],
                    [
                        'name' => $material[0],
                        'sku' => $material[3],
                        'barcode' => $this->generateBarcode(),
                        'category_id' => $group['category']->id,
                        'unit' => $material[1],
                        'cost_price' => $material[2],
                        'track_quantity' => true,
                        'low_stock_threshold' => $this->getLowStockThreshold($material[1]),
                        'expiry_tracking' => in_array($material[0], ['Milk', 'Curd', 'Paneer', 'Chicken', 'Mutton', 'Fish', 'Prawns', 'Eggs', 'Cream', 'Cheese']),
                        'status' => 'active',
                        'description' => $this->getDescription($material[0]),
                    ]
                );
            }
        }

        return $rawMaterials;
    }

    private function createMenuItems(array $categories): array
    {
        $menuItems = [];

        // Appetizers
        $appetizerCategory = collect($categories)->firstWhere('slug', 'appetizers');
        $appetizers = [
            ['Samosa', 30.00, 'Crispy fried samosa with potato filling'],
            ['Pakora', 40.00, 'Mixed vegetable pakoras'],
            ['Paneer Tikka', 180.00, 'Grilled paneer cubes'],
            ['Chicken Tikka', 220.00, 'Tandoori chicken tikka'],
            ['Spring Roll', 50.00, 'Vegetable spring rolls'],
            ['Aloo Tikki', 45.00, 'Spiced potato patties'],
            ['Onion Rings', 60.00, 'Crispy onion rings'],
            ['Chicken Wings', 200.00, 'Spicy chicken wings'],
            ['Fish Fingers', 180.00, 'Breaded fish fingers'],
            ['Mushroom Fry', 150.00, 'Spiced fried mushrooms'],
            ['Chicken Lollipop', 220.00, 'Spicy chicken lollipops'],
            ['Chilli Chicken', 240.00, 'Indo-Chinese chilli chicken'],
            ['Gobi Manchurian', 160.00, 'Cauliflower in manchurian sauce'],
            ['Baby Corn Manchurian', 170.00, 'Baby corn in manchurian sauce'],
            ['Chicken 65', 230.00, 'Spicy deep fried chicken'],
            ['Paneer 65', 190.00, 'Spicy deep fried paneer'],
            ['Chicken Popcorn', 200.00, 'Bite-sized chicken pieces'],
            ['French Fries', 80.00, 'Crispy french fries'],
            ['Cheese Balls', 120.00, 'Deep fried cheese balls'],
            ['Corn Fritters', 90.00, 'Crispy corn fritters'],
        ];

        // Soups
        $soupCategory = collect($categories)->firstWhere('slug', 'soups');
        $soups = [
            ['Tomato Soup', 80.00, 'Hot tomato soup'],
            ['Sweet Corn Soup', 90.00, 'Creamy sweet corn soup'],
            ['Chicken Soup', 120.00, 'Hot chicken soup'],
            ['Mushroom Soup', 100.00, 'Creamy mushroom soup'],
            ['Manchow Soup', 110.00, 'Spicy manchow soup'],
            ['Hot & Sour Soup', 100.00, 'Tangy hot and sour soup'],
        ];

        // Salads
        $saladCategory = collect($categories)->firstWhere('slug', 'salads');
        $salads = [
            ['Green Salad', 80.00, 'Fresh mixed green salad'],
            ['Caesar Salad', 150.00, 'Classic caesar salad'],
            ['Fruit Salad', 100.00, 'Fresh fruit salad'],
            ['Coleslaw', 70.00, 'Creamy coleslaw'],
        ];

        // Main Course
        $mainCategory = collect($categories)->firstWhere('slug', 'main-course');
        $mainCourse = [
            ['Butter Chicken', 280.00, 'Creamy butter chicken'],
            ['Chicken Curry', 250.00, 'Spicy chicken curry'],
            ['Mutton Curry', 350.00, 'Rich mutton curry'],
            ['Fish Curry', 300.00, 'Spicy fish curry'],
            ['Paneer Butter Masala', 240.00, 'Creamy paneer curry'],
            ['Dal Makhani', 180.00, 'Creamy black dal'],
            ['Dal Tadka', 150.00, 'Tempered yellow dal'],
            ['Chana Masala', 160.00, 'Spiced chickpea curry'],
            ['Rajma Masala', 170.00, 'Kidney bean curry'],
            ['Aloo Gobi', 140.00, 'Potato and cauliflower curry'],
            ['Baingan Bharta', 150.00, 'Roasted eggplant curry'],
            ['Bhindi Masala', 160.00, 'Okra curry'],
        ];

        // Rice & Biryani
        $riceCategory = collect($categories)->firstWhere('slug', 'rice-biryani');
        $rice = [
            ['Chicken Biryani', 280.00, 'Fragrant chicken biryani'],
            ['Mutton Biryani', 350.00, 'Rich mutton biryani'],
            ['Vegetable Biryani', 200.00, 'Mixed vegetable biryani'],
            ['Egg Biryani', 220.00, 'Egg biryani'],
            ['Fried Rice', 150.00, 'Vegetable fried rice'],
            ['Jeera Rice', 120.00, 'Cumin rice'],
            ['Lemon Rice', 130.00, 'Tangy lemon rice'],
            ['Curd Rice', 110.00, 'Cooling curd rice'],
            ['Tomato Rice', 140.00, 'Spicy tomato rice'],
            ['Pulao', 160.00, 'Mixed vegetable pulao'],
        ];

        // Breads
        $breadCategory = collect($categories)->firstWhere('slug', 'breads');
        $breads = [
            ['Naan', 30.00, 'Plain naan'],
            ['Butter Naan', 40.00, 'Buttered naan'],
            ['Garlic Naan', 50.00, 'Garlic flavored naan'],
            ['Roti', 15.00, 'Whole wheat roti'],
            ['Paratha', 40.00, 'Layered paratha'],
            ['Aloo Paratha', 60.00, 'Potato stuffed paratha'],
            ['Lachha Paratha', 50.00, 'Layered paratha'],
            ['Kulcha', 45.00, 'Soft kulcha'],
            ['Rumali Roti', 35.00, 'Thin rumali roti'],
            ['Tandoori Roti', 25.00, 'Tandoori roti'],
        ];

        // Curries
        $curryCategory = collect($categories)->firstWhere('slug', 'curries');
        $curries = [
            ['Kadai Paneer', 240.00, 'Paneer in kadai masala'],
            ['Palak Paneer', 230.00, 'Spinach and paneer curry'],
            ['Matar Paneer', 220.00, 'Peas and paneer curry'],
            ['Shahi Paneer', 250.00, 'Royal paneer curry'],
            ['Malai Kofta', 260.00, 'Creamy kofta curry'],
            ['Navratan Korma', 270.00, 'Mixed vegetable korma'],
            ['Chicken Korma', 280.00, 'Creamy chicken korma'],
            ['Mutton Korma', 360.00, 'Rich mutton korma'],
        ];

        // Tandoori
        $tandooriCategory = collect($categories)->firstWhere('slug', 'tandoori');
        $tandoori = [
            ['Tandoori Chicken', 300.00, 'Whole tandoori chicken'],
            ['Chicken Tandoori Half', 180.00, 'Half tandoori chicken'],
            ['Tandoori Fish', 280.00, 'Tandoori fish'],
            ['Seekh Kebab', 200.00, 'Minced meat kebabs'],
            ['Paneer Tikka', 180.00, 'Grilled paneer'],
            ['Reshmi Kebab', 220.00, 'Soft chicken kebabs'],
            ['Tangdi Kebab', 190.00, 'Chicken leg kebabs'],
        ];

        // Desserts
        $dessertCategory = collect($categories)->firstWhere('slug', 'desserts');
        $desserts = [
            ['Gulab Jamun', 60.00, 'Sweet milk dumplings'],
            ['Rasgulla', 50.00, 'Spongy sweet balls'],
            ['Kheer', 80.00, 'Rice pudding'],
            ['Ice Cream', 70.00, 'Vanilla ice cream'],
            ['Halwa', 90.00, 'Sweet halwa'],
            ['Jalebi', 55.00, 'Crispy sweet jalebi'],
            ['Rasmalai', 70.00, 'Creamy rasmalai'],
            ['Kulfi', 65.00, 'Frozen dessert'],
        ];

        // Beverages
        $bevCategory = collect($categories)->firstWhere('slug', 'beverages');
        $beverages = [
            ['Tea', 20.00, 'Hot tea'],
            ['Coffee', 30.00, 'Hot coffee'],
            ['Cold Coffee', 50.00, 'Iced coffee'],
            ['Lassi', 40.00, 'Sweet lassi'],
            ['Buttermilk', 30.00, 'Spiced buttermilk'],
            ['Fresh Lime Soda', 35.00, 'Lime soda'],
            ['Mango Shake', 60.00, 'Mango milkshake'],
            ['Banana Shake', 55.00, 'Banana milkshake'],
            ['Soft Drink', 40.00, 'Cold soft drink'],
            ['Mineral Water', 20.00, 'Bottled water'],
        ];

        // Snacks
        $snackCategory = collect($categories)->firstWhere('slug', 'snacks');
        $snacks = [
            ['Vada Pav', 25.00, 'Spicy potato vada in bun'],
            ['Pav Bhaji', 120.00, 'Spiced vegetable curry with bread'],
            ['Dosa', 80.00, 'Crispy dosa'],
            ['Idli', 60.00, 'Steamed rice cakes'],
            ['Uttapam', 90.00, 'Thick dosa with toppings'],
            ['Poha', 50.00, 'Flattened rice snack'],
            ['Upma', 55.00, 'Semolina upma'],
            ['Bhel Puri', 60.00, 'Spicy puffed rice snack'],
            ['Pani Puri', 50.00, 'Crispy puris with tangy water'],
            ['Sev Puri', 55.00, 'Puri with sev and chutney'],
            ['Dahi Puri', 60.00, 'Puri with yogurt'],
            ['Ragda Pattice', 80.00, 'Potato patties with white peas'],
            ['Misal Pav', 90.00, 'Spicy sprouted curry with bread'],
            ['Kachori', 40.00, 'Deep fried stuffed snack'],
            ['Samosa Chaat', 70.00, 'Samosa with chutneys'],
        ];

        // Breakfast
        $breakfastCategory = collect($categories)->firstWhere('slug', 'breakfast');
        $breakfast = [
            ['Paratha Set', 80.00, 'Paratha with curd and pickle'],
            ['Puri Sabzi', 70.00, 'Puri with vegetable curry'],
            ['Chole Bhature', 100.00, 'Chickpeas with fried bread'],
            ['Aloo Paratha', 60.00, 'Potato stuffed paratha'],
            ['Masala Dosa', 90.00, 'Spiced dosa'],
            ['Rava Dosa', 85.00, 'Semolina dosa'],
            ['Medu Vada', 65.00, 'Lentil donuts'],
            ['Sambar Vada', 70.00, 'Vada in sambar'],
            ['Rava Upma', 55.00, 'Semolina upma'],
            ['Poha', 50.00, 'Flattened rice'],
            ['Sabudana Khichdi', 60.00, 'Tapioca pearls khichdi'],
            ['Dhokla', 70.00, 'Steamed gram flour snack'],
            ['Khaman', 75.00, 'Spongy dhokla'],
            ['Thepla', 50.00, 'Gujarati flatbread'],
        ];

        // Combine all menu items
        $allMenuItems = [
            ['items' => $appetizers, 'category' => $appetizerCategory],
            ['items' => $soups, 'category' => $soupCategory],
            ['items' => $salads, 'category' => $saladCategory],
            ['items' => $mainCourse, 'category' => $mainCategory],
            ['items' => $rice, 'category' => $riceCategory],
            ['items' => $breads, 'category' => $breadCategory],
            ['items' => $curries, 'category' => $curryCategory],
            ['items' => $tandoori, 'category' => $tandooriCategory],
            ['items' => $desserts, 'category' => $dessertCategory],
            ['items' => $beverages, 'category' => $bevCategory],
            ['items' => $snacks, 'category' => $snackCategory],
            ['items' => $breakfast, 'category' => $breakfastCategory],
        ];

        $counter = 1;
        foreach ($allMenuItems as $group) {
            foreach ($group['items'] as $item) {
                $sku = 'MI-' . strtoupper(Str::slug($item[0], '-')) . '-' . str_pad($counter, 3, '0', STR_PAD_LEFT);
                $menuItems[] = MenuItem::firstOrCreate(
                    ['sku' => $sku],
                    [
                        'name' => $item[0],
                        'sku' => $sku,
                        'barcode' => $this->generateBarcode(),
                        'category_id' => $group['category']->id,
                        'selling_price' => $item[1],
                        'tax_rate' => $this->getTaxRate($item[1]),
                        'description' => $item[2],
                        'status' => 'active',
                    ]
                );
                $counter++;
            }
        }

        return $menuItems;
    }

    private function createVariants(array $menuItems): void
    {
        foreach ($menuItems as $menuItem) {
            $itemName = strtolower($menuItem->name);
            $variants = [];

            // Biryani items - Full, Half, Single, Jumbo
            if (str_contains($itemName, 'biryani')) {
                $variants = [
                    ['name' => 'Full', 'price' => $menuItem->selling_price * 1.0, 'display_order' => 1, 'is_default' => true],
                    ['name' => 'Half', 'price' => $menuItem->selling_price * 0.6, 'display_order' => 2],
                    ['name' => 'Single', 'price' => $menuItem->selling_price * 0.4, 'display_order' => 3],
                    ['name' => 'Jumbo', 'price' => $menuItem->selling_price * 1.4, 'display_order' => 4],
                ];
            }
            // Rice items - Full, Half, Single
            elseif (str_contains($itemName, 'rice') && !str_contains($itemName, 'biryani')) {
                $variants = [
                    ['name' => 'Full', 'price' => $menuItem->selling_price * 1.0, 'display_order' => 1, 'is_default' => true],
                    ['name' => 'Half', 'price' => $menuItem->selling_price * 0.6, 'display_order' => 2],
                    ['name' => 'Single', 'price' => $menuItem->selling_price * 0.4, 'display_order' => 3],
                ];
            }
            // Curry items - Full, Half, Single
            elseif (in_array($menuItem->category->slug ?? '', ['curries', 'main-course'])) {
                $variants = [
                    ['name' => 'Full', 'price' => $menuItem->selling_price * 1.0, 'display_order' => 1, 'is_default' => true],
                    ['name' => 'Half', 'price' => $menuItem->selling_price * 0.55, 'display_order' => 2],
                    ['name' => 'Single', 'price' => $menuItem->selling_price * 0.33, 'display_order' => 3],
                ];
            }
            // Drinks/Beverages - 100ml, 500ml, 1 Liter
            elseif (in_array($menuItem->category->slug ?? '', ['beverages'])) {
                $basePrice = $menuItem->selling_price;
                // Assume base price is for 500ml
                $variants = [
                    ['name' => '100ml', 'price' => $basePrice * 0.3, 'display_order' => 1],
                    ['name' => '500ml', 'price' => $basePrice * 1.0, 'display_order' => 2, 'is_default' => true],
                    ['name' => '1 Liter', 'price' => $basePrice * 1.5, 'display_order' => 3],
                ];
            }
            // Soups - Single, One by Two
            elseif (str_contains($itemName, 'soup')) {
                $variants = [
                    ['name' => 'Single', 'price' => $menuItem->selling_price * 1.0, 'display_order' => 1, 'is_default' => true],
                    ['name' => 'One by Two', 'price' => $menuItem->selling_price * 1.5, 'display_order' => 2],
                ];
            }

            // Create variants if any defined
            if (!empty($variants)) {
                foreach ($variants as $variantData) {
                    MenuItemVariant::firstOrCreate(
                        [
                            'menu_item_id' => $menuItem->id,
                            'name' => $variantData['name'],
                        ],
                        [
                            'menu_item_id' => $menuItem->id,
                            'name' => $variantData['name'],
                            'slug' => Str::slug($variantData['name']),
                            'price' => $variantData['price'],
                            'display_order' => $variantData['display_order'] ?? 0,
                            'is_default' => $variantData['is_default'] ?? false,
                            'status' => 'active',
                        ]
                    );
                }
            }
        }
    }

    private function createRecipes(array $menuItems, array $rawMaterials): void
    {
        // Create recipes for some menu items (not all need recipes)
        $recipesToCreate = [
            // Biryanis
            'Chicken Biryani' => [
                ['Rice Basmati', 0.5, 'kg'],
                ['Chicken', 0.3, 'kg'],
                ['Onion', 0.2, 'kg'],
                ['Tomato', 0.15, 'kg'],
                ['Ginger', 0.02, 'kg'],
                ['Garlic', 0.02, 'kg'],
                ['Turmeric Powder', 0.01, 'kg'],
                ['Red Chilli Powder', 0.01, 'kg'],
                ['Garam Masala', 0.005, 'kg'],
                ['Salt', 0.01, 'kg'],
                ['Oil', 0.05, 'liter'],
            ],
            'Butter Chicken' => [
                ['Chicken', 0.4, 'kg'],
                ['Tomato', 0.3, 'kg'],
                ['Onion', 0.2, 'kg'],
                ['Butter', 0.05, 'kg'],
                ['Cream', 0.1, 'liter'],
                ['Ginger', 0.02, 'kg'],
                ['Garlic', 0.02, 'kg'],
                ['Garam Masala', 0.01, 'kg'],
                ['Turmeric Powder', 0.005, 'kg'],
                ['Salt', 0.01, 'kg'],
            ],
            'Paneer Butter Masala' => [
                ['Paneer', 0.3, 'kg'],
                ['Tomato', 0.3, 'kg'],
                ['Onion', 0.2, 'kg'],
                ['Butter', 0.05, 'kg'],
                ['Cream', 0.1, 'liter'],
                ['Ginger', 0.02, 'kg'],
                ['Garlic', 0.02, 'kg'],
                ['Garam Masala', 0.01, 'kg'],
                ['Turmeric Powder', 0.005, 'kg'],
                ['Salt', 0.01, 'kg'],
            ],
            'Dal Makhani' => [
                ['Toor Dal', 0.2, 'kg'],
                ['Rajma', 0.1, 'kg'],
                ['Tomato', 0.2, 'kg'],
                ['Onion', 0.15, 'kg'],
                ['Butter', 0.03, 'kg'],
                ['Cream', 0.05, 'liter'],
                ['Ginger', 0.01, 'kg'],
                ['Garlic', 0.01, 'kg'],
                ['Garam Masala', 0.005, 'kg'],
                ['Salt', 0.01, 'kg'],
            ],
            'Naan' => [
                ['Wheat Flour', 0.2, 'kg'],
                ['Maida', 0.1, 'kg'],
                ['Curd', 0.05, 'kg'],
                ['Salt', 0.005, 'kg'],
                ['Refined Oil', 0.02, 'liter'],
            ],
            'Tea' => [
                ['Tea Leaves', 0.01, 'kg'],
                ['Milk', 0.1, 'liter'],
                ['Sugar', 0.02, 'kg'],
            ],
        ];

        foreach ($recipesToCreate as $menuItemName => $ingredients) {
            $menuItem = collect($menuItems)->firstWhere('name', $menuItemName);
            if (!$menuItem) continue;

            $recipe = Recipe::firstOrCreate(
                ['menu_item_id' => $menuItem->id],
                [
                    'name' => $menuItemName . ' Recipe',
                    'description' => 'Recipe for ' . $menuItemName,
                    'yield_quantity' => 1,
                    'unit' => 'serving',
                    'preparation_time' => rand(10, 30),
                    'cooking_time' => rand(15, 60),
                    'status' => 'active',
                ]
            );

            // Clear existing ingredients
            RecipeIngredient::where('recipe_id', $recipe->id)->delete();

            // Add ingredients
            foreach ($ingredients as $ingredient) {
                $rawMaterial = collect($rawMaterials)->firstWhere('name', $ingredient[0]);
                if (!$rawMaterial) continue;

                RecipeIngredient::create([
                    'recipe_id' => $recipe->id,
                    'ingredient_item_id' => $rawMaterial->id,
                    'quantity' => $ingredient[1],
                    'unit' => $ingredient[2],
                ]);
            }
        }
    }

    private function assignMenuItemsToLocations(array $menuItems): void
    {
        $locations = Location::all();
        if ($locations->isEmpty()) {
            return;
        }
        $syncData = [];
        foreach ($locations as $location) {
            $syncData[$location->id] = ['is_active' => true];
        }
        foreach ($menuItems as $menuItem) {
            $menuItem->locations()->sync($syncData);
        }
    }

    private function createStockQuantities(array $rawMaterials, int $locationId): void
    {
        // Get or create default stock location
        $stockLocation = StockLocation::where('location_id', $locationId)->where('is_default', true)->first();
        if (!$stockLocation) {
            $stockLocation = StockLocation::create([
                'location_id' => $locationId,
                'name' => 'Main Storage',
                'is_default' => true,
            ]);
        }

        foreach ($rawMaterials as $material) {
            ItemQuantity::firstOrCreate(
                [
                    'item_id' => $material->id,
                    'location_id' => $locationId,
                    'stock_location_id' => $stockLocation->id,
                ],
                [
                    'quantity' => $this->getInitialStock($material->name, $material->unit),
                    'reserved_quantity' => 0,
                ]
            );
        }
    }

    private function generateBarcode(): string
    {
        return (string) rand(1000000000000, 9999999999999);
    }

    private function getLowStockThreshold(string $unit): float
    {
        return match($unit) {
            'kg' => 5.0,
            'liter' => 3.0,
            'bottle' => 2.0,
            'dozen' => 1.0,
            default => 10.0,
        };
    }

    private function getDescription(string $name): string
    {
        return "Fresh {$name} - Restaurant quality ingredient";
    }

    private function getTaxRate(float $price): float
    {
        // Higher priced items have higher tax
        if ($price >= 200) return 5.00;
        if ($price >= 100) return 3.00;
        return 0.00;
    }

    private function getInitialStock(string $name, string $unit): float
    {
        // Set realistic initial stock based on item type
        $baseStock = match($unit) {
            'kg' => rand(20, 100),
            'liter' => rand(10, 50),
            'bottle' => rand(5, 20),
            'dozen' => rand(2, 10),
            default => rand(10, 50),
        };

        // Adjust for expensive items
        if (in_array($name, ['Cardamom', 'Cloves', 'Asafoetida', 'Almonds', 'Cashews'])) {
            return $baseStock * 0.1; // Less stock for expensive items
        }

        return $baseStock;
    }
}

