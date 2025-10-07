<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Chocolate Truffle Cake',
                'slug' => 'chocolate-truffle-cake',
                'description' => 'This round cream cake is full of chocolate sponge and chocolate cream. It\'s perfect for every celebration like a birthday or anniversary, and everyone can enjoy it as it comes in an eggless only. This is one of the best selling cake and most loved product on FlowerAura.',
                'price' => 595.0,
                
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Confetti Birthday Vanilla Photo Cake- Half Kg',
                'slug' => 'confetti-birthday-vanilla-photo-cake--half-kg',
                'description' => 'Beneath its flawless vanilla exterior lies a world of sweetness, as layers of moist cake merge with a velvety vanilla frosting. The centrepiece is a cherished photo, seamlessly integrated into a vibrant confetti design that encapsulates the spirit of celebration. The words \'Happy Birthday\' elegantly dance amid the confetti, creating a visual symphony of joy. This cake is not just a dessert but a delicious expression of love on your loved ones special day.
Product Details:

Flavour: Vanilla
Weight: Half Kg
Cake version: Contains egg
Type of cake: Photo cream cake
Shape: Round
Serves: 4-6 people
Size: 15 cm (approx)
Net Quantity- 1
Country of Origin- India',
                'price' => 999.0,
                
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Picture-Perfect Chocolate Jar Cakes Set of 2',
                'slug' => 'picture-perfect-chocolate-jar-cakes-set-of-2',
                'description' => 'Savour the decadence of our Chocolate Bliss Jar Cake Duo. This set of two rich and indulgent chocolate jar cakes can be personalised with a picture of your choice, making every celebration extra special. Perfect for birthdays, these delightful treats combine layers of moist chocolate cake and creamy frosting in a convenient jar. Add a personal touch to their dessert and make moments unforgettable with this unique indulgence.
Product Details:

Flavour: Chocolate
Type of cake: Jar cake
Net quantity: Set of 2 pcs
Serves: 2 People
Cake version: Contains egg
For personalisation please provide us with an image.
Country Of Origin: India',
                'price' => 699.0,
                
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Chocolate Truffle Delicious Cake Half kg Eggless',
                'slug' => 'chocolate-truffle-delicious-cake-half-kg-eggless',
                'description' => 'Product Details:

Cake Flavour- Truffle
Version- Eggless
Shape- Round
Weight: 500 gm
Net Quantity: 1 Cake
Diameter: 7.5 inch
Country Of Origin: India
Serves: 4-6 People
Ingredients:

Chocolate premix, Refined oil, Breakfast Sugar, Chocolate Truffle Base, Dark Chocolate compound, Karonda Cherry, Chocolate Glaze
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box..',
                'price' => 599.0,
                
                'is_active' => true,
                'sort_order' => 4,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Butterscotch Cake Half kg Eggless',
                'slug' => 'butterscotch-cake-half-kg-eggless',
                'description' => 'Product Details:

Cake Flavour- Butterscotch
Version- Eggless
Type of Cake - Cream
Shape- Round
Weight: 500 gm
Net Quantity: 1 Cake
Diameter: 7.5 inch
Country Of Origin: India
Serves: 4-6 People
Ingredients:

Vanilla premix, Refined oil, Breakfast Sugar, Whip topping cream, Dark Chocolate compound, White Chocolate Compound, ButterScotch Crush, Caramel Filling, ButterScotch Nuts, ButterScotch Essence, Color Yellow, Color Orange
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box..',
                'price' => 599.0,
                
                'is_active' => true,
                'sort_order' => 5,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Nutella Royale Cheesecake Eggless',
                'slug' => 'nutella-royale-cheesecake-eggless',
                'description' => 'Experience a slice of heaven with the Nutella Cheesecake a luxurious creation that transports anyone to a world of pure indulgence. Swirls of rich Nutella weave through velvety cream cheese cradled in a buttery golden crust creating a symphony of flavours that s as enchanting as it is irresistible. Perfect for those who revel in decadence this cheesecake is the ultimate gift transforming any moment into a celebration of refined taste and indulgent delight.
Product Details:

Flavour : Nutella Cheesecake
Weight : 500gm
Cake version : Eggless
Cake Type : Cream
Serves: 4-6 people
Size: 15.24 cm approx
Net Quantity- 1
Country Of Origin: India',
                'price' => 1399.0,
                
                'is_active' => true,
                'sort_order' => 6,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Floral Vanilla Cream Cake Half Kg Eggless',
                'slug' => 'floral-vanilla-cream-cake-half-kg-eggless',
                'description' => 'Product Details:-

Cake Flavour- Vanilla
Version- Eggless
Type of Cake- Cream Cake
Weight- Half Kg
Shape- Round
Serves- 4-6 People
Size: 15 cm (approx)
Net Quantity- 1
Country of Origin- India
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box.',
                'price' => 625.0,
                
                'is_active' => true,
                'sort_order' => 7,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Fruit Overload Cake Half Kg',
                'slug' => 'fruit-overload-cake-half-kg',
                'description' => 'Product Details:

Cake Flavour- Pineapple Fruit Cake
Type of Cake- Cream
Shape- Round
Weight: 500 gm
Net Quantity: 1 Cake
Diameter: 7.5 inch
Country Of Origin: India
Serves: 4-6 People
Ingredients:

Vanilla premix, Refined oil, Breakfast Sugar, Whip topping cream, Mix fruit Essence, Mix Fruit Cocktail, White Chocolate Compound, Corn flake, Karonda Cherry, Papaya, Apple, Kiwi,Neutral Glaze
Please Note:

The above mentioned weight is for the Cake only. The sweet added to the cake is not added in the weight.
The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box..',
                'price' => 749.0,
                
                'is_active' => true,
                'sort_order' => 8,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Divine Mango Cream Cake',
                'slug' => 'divine-mango-cream-cake',
                'description' => 'Get ready to indulge a mango lover with this sinfully delicious cake This exquisite Divine Mango Cream Cake is a true celebration of the tropical fruits irresistible flavour. With each decadent slice, they will experience a burst of juicy mango goodness that will transport their taste buds to paradise. Here is a gift that promises pure mango bliss.
Product Details:

Type of cake: Cream cake
Flavour: Mango
Weight: Half kg
Shape- round
Size: 15 cm (approx)
Serves- 4 to 6 people
Cake version: Contains egg
Net Quantity- 1
Country of Origin- India',
                'price' => 749.0,
                
                'is_active' => true,
                'sort_order' => 9,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Creamy Mango Delight Cake',
                'slug' => 'creamy-mango-delight-cake',
                'description' => 'With its vibrant yellow hue and tantalising aroma, the Creamy Mango Delight Cake is sure to captivate the senses from the very first glance Whether its a birthday, anniversary, or any special occasion, this cream cake is sure to bring joy and sweetness to any celebration. A perfect treat for mango lovers who can\'t resist the sweet and tangy taste of this fruit.
Product Details:

Type of cake: Cream cake
Flavour- Mango
Weight: Half kg
Shape: Round
Size: 15 cm (approx)
Serves- 4 to 6 people
Cake version: Contains egg
Net Quantity- 1
Country of Origin- India',
                'price' => 749.0,
                
                'is_active' => true,
                'sort_order' => 10,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Chocolate Fruit Gateau Cake- Half kg',
                'slug' => 'chocolate-fruit-gateau-cake--half-kg',
                'description' => 'Product Details:

Cake Flavour- Chocolate
Type of Cake - Cream
Weight- Half Kg
Shape- Round
Serves- 4-6 People
Size: 15 cm (approx)
Net Quantity- 1
Country of Origin- India
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box.
This cake will be garnished with fresh cut fruits as per seasonal availability. The picture is only for representation and the actual fruits used might vary.',
                'price' => 825.0,
                
                'is_active' => true,
                'sort_order' => 11,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Fruit Chocolate Cake Half kg',
                'slug' => 'fruit-chocolate-cake-half-kg',
                'description' => 'Product Details:

Cake Flavour- Chocolate
Type of Cake - Cream
Weight- Half Kg
Shape- Round
Serves- 4-6 People
Size: 15 cm (approx)
Net Quantity- 1
Country of Origin- India
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box.
This cake will be garnished with fresh cut fruits as per seasonal availability. The picture is only for representation and the actual fruits used might vary.',
                'price' => 825.0,
                
                'is_active' => true,
                'sort_order' => 12,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Fresh Fruit Vanilla Cake Half Kg',
                'slug' => 'fresh-fruit-vanilla-cake-half-kg',
                'description' => 'Product Details:

Cake Flavour- Fresh Fruit Vanilla
Type of Cake- Cream
Weight- Half Kg
Shape- Round
Serves- 4-6 People
Size: 15 cm (approx)
Net Quantity- 1
Country of Origin- India
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box.',
                'price' => 825.0,
                
                'is_active' => true,
                'sort_order' => 13,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Dates & Walnuts Mixed Dry Cake 500gms',
                'slug' => 'dates-walnuts-mixed-dry-cake-500gms',
                'description' => 'Product Details:

Cake Flavour- Dates Walnuts
Type of Cake- Eggless Dry Cake
Weight- 500 gms
Net Quantity: 1 Cake
Shape- Round
Serves- 4-6 People
Diameter: 7.5 inch
Candles Knife are not included
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
Country of Origin: India
Ingredients

Ingredients: Calpro Choco Premix, Refined Oil, Bake Magic, Dates, Walnut',
                'price' => 849.0,
                
                'is_active' => true,
                'sort_order' => 14,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Dates & Walnuts Mixed Dry Cake 500 grams',
                'slug' => 'dates-walnuts-mixed-dry-cake-500-grams',
                'description' => 'Product Details:

Cake Flavour- Dates Walnuts
Type of Cake- Eggless Dry Cake
Weight- 500 gms
Net Quantity: 1 Cake
Shape- Round
Serves- 4-6 People
Diameter: 7.5 inch
Candles Knife are not included
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
Ingredients

Ingredients: Calpro Choco Premix, Refined Oil, Bake Magic, Dates, Walnut',
                'price' => 749.0,
                
                'is_active' => true,
                'sort_order' => 15,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Mixed Fruit Delicious Dry Cake 500gms',
                'slug' => 'mixed-fruit-delicious-dry-cake-500gms',
                'description' => 'Product Details:

Cake Flavour- Mix Fruit
Type of Cake- Eggless Dry Cake
Weight- Half Kg
Shape- Round
Serves- 4-6 People
Size: 15 cm (approx)
Candles Knife are not included
Net Quantity- 1
Country of Origin- India
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.',
                'price' => 599.0,
                
                'is_active' => true,
                'sort_order' => 16,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Figs N Honey Dry Cake 500 grams',
                'slug' => 'figs-n-honey-dry-cake-500-grams',
                'description' => 'Product Details:

One Figs Honey Dry Cake
Weight- 500 gms
Dimensions- 15 x 5.5 cms
Shelf Life- 15 Days
Ingredients- Natural Identical Substances Milk, Butter, Figs Honey
Net Quantity- 1
Country of Origin- India
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.',
                'price' => 699.0,
                
                'is_active' => true,
                'sort_order' => 17,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Rose Paradise Chocolate Cake Half Kg',
                'slug' => 'rose-paradise-chocolate-cake-half-kg',
                'description' => 'Product Details:

Cake Flavour- Chocolate
Type of Cake- Cream
Shape- Round
Weight: 500 gm
Net Quantity: 1 Cake
Diameter: 7.5 inch
Country Of Origin: India
Serves: 4-6 People
Ingredients:

Chocolate premix, Refined oil, Breakfast Sugar, Whip topping cream, Chocolate Truffle Base, Dark Chocolate compound, Pink Colour, Blue colour, Dark Chocochips
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box..',
                'price' => 599.0,
                
                'is_active' => true,
                'sort_order' => 18,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Chocolate Caramel Fudge Cake Half Kg',
                'slug' => 'chocolate-caramel-fudge-cake-half-kg',
                'description' => 'Product Details:

Cake Flavour- Caramel
Type of Cake- Cream Cake
Shape- Round
Weight: 500 gm
Net Quantity: 1 Cake
Diameter: 7.5 inch
Country Of Origin: India
Serves: 4-6 People
Ingredients:

Chocolate premix, Refined oil, Breakfast Sugar, Whip topping cream, Chocolate Truffle Base, Dark Chocolate compound, Caramel filling, Oreo Biscuit
Please Note:
The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box.',
                'price' => 625.0,
                
                'is_active' => true,
                'sort_order' => 19,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Butterscotch Crunch Eggless Cake',
                'slug' => 'butterscotch-crunch-eggless-cake',
                'description' => 'Delight in the sweet sophistication of our Butterscotch cream cake, adorned with a heartfelt "Happy Birthday." With its rich butterscotch flavour and creamy layers, its a delectable gift for birthdays. Treat your loved ones to a moment of indulgence and joy with this special creation, a gesture that speaks volumes of love and appreciation. Perfect for anyone who deserves a slice of happiness on their special day.
Product Details:

Flavour: Butterscotch
Weight: Half Kg
Cake version: Eggless
Type of cake: Cream cake
Shape: Round
Serves: 4-6 people
Size: 15 cm (approx)
Net Quantity- 1
Country of Origin- India',
                'price' => 649.0,
                
                'is_active' => true,
                'sort_order' => 20,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Black Forest Bento Cake 250 Gram',
                'slug' => 'black-forest-bento-cake-250-gram',
                'description' => 'Experience the ultimate delight in gifting with our black forest bento cream cake. Rich layers of chocolate and luscious cream, adorned with cherries, create a symphony of flavours. Crafted for 2-3 people to enjoy, its a thoughtful gesture that encapsulates celebration. Give the gift of decadence and joy, a true embodiment of your affection and a perfect way to celebrate special moments.
Product Details:

Flavour: Black forest
Type of Cake :Cream Cake
Shape : Round
Cakes Version : Contains Egg
Weight: 250 gm
Net Quantity: 1 Cake
Diameter: 5 inch
Country Of Origin: India
Serves: 2-3 People
Ingredients:

Chocolate Sponge, Breakfast sugar, Whipped topping Cream, Chocolate Truffle Base, Dark Chocolate compound.',
                'price' => 399.0,
                
                'is_active' => true,
                'sort_order' => 21,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Red Velvet Fresh Cream Cake Half kg Eggless',
                'slug' => 'red-velvet-fresh-cream-cake-half-kg-eggless',
                'description' => 'Product Details:

Cake Flavour- Red Velvet
Version- Eggless
Type of Cake - Cream
Shape- Round
Weight: 500 gm
Net Quantity: 1 Cake
Diameter: 7.5 inch
Country Of Origin: India
Serves: 4-6 People
Ingredients:

Red Velvet Premix, Refined oil, Breakfast Sugar, Whip Cream, Cream Cheese, Tamato red colour, Red Velvet Sponge crumble
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box..',
                'price' => 749.0,
                
                'is_active' => true,
                'sort_order' => 22,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Chocolate Trio Cake- Half Kg',
                'slug' => 'chocolate-trio-cake--half-kg',
                'description' => 'Treat someone special to our Chocolate Trio Cake, a symphony of decadence featuring layers of rich chocolate cake, velvety ganache, and silky chocolate mousse. Perfect for the chocolate connoisseur in your life, this indulgent delight is a gift of pure bliss. Its unique combination of chocolate flavours and luxurious texture makes it an unforgettable choice for anyone with a sweet tooth craving luxury.
Product Details:

Flavour: Chocolate trio cake
Weight: Half Kg
Cake version: Contains egg
Type of cake: cream cake
Shape: Round
Serves: 4-6 people
Size: 15 cm (approx)
Net Quantity: 1
Country Of Origin: India
FSSAI License No. 10019011006502',
                'price' => 699.0,
                
                'is_active' => true,
                'sort_order' => 23,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Chocolate Truffle Cake',
                'slug' => 'chocolate-truffle-cake',
                'description' => 'This round cream cake is full of chocolate sponge and chocolate cream. It\'s perfect for every celebration like a birthday or anniversary, and everyone can enjoy it as it comes in an eggless only. This is one of the best selling cake and most loved product on FlowerAura.',
                'price' => 595.0,
                
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Confetti Birthday Vanilla Photo Cake- Half Kg',
                'slug' => 'confetti-birthday-vanilla-photo-cake--half-kg',
                'description' => 'Beneath its flawless vanilla exterior lies a world of sweetness, as layers of moist cake merge with a velvety vanilla frosting. The centrepiece is a cherished photo, seamlessly integrated into a vibrant confetti design that encapsulates the spirit of celebration. The words \'Happy Birthday\' elegantly dance amid the confetti, creating a visual symphony of joy. This cake is not just a dessert but a delicious expression of love on your loved ones special day.
Product Details:

Flavour: Vanilla
Weight: Half Kg
Cake version: Contains egg
Type of cake: Photo cream cake
Shape: Round
Serves: 4-6 people
Size: 15 cm (approx)
Net Quantity- 1
Country of Origin- India',
                'price' => 999.0,
                
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Picture-Perfect Chocolate Jar Cakes Set of 2',
                'slug' => 'picture-perfect-chocolate-jar-cakes-set-of-2',
                'description' => 'Savour the decadence of our Chocolate Bliss Jar Cake Duo. This set of two rich and indulgent chocolate jar cakes can be personalised with a picture of your choice, making every celebration extra special. Perfect for birthdays, these delightful treats combine layers of moist chocolate cake and creamy frosting in a convenient jar. Add a personal touch to their dessert and make moments unforgettable with this unique indulgence.
Product Details:

Flavour: Chocolate
Type of cake: Jar cake
Net quantity: Set of 2 pcs
Serves: 2 People
Cake version: Contains egg
For personalisation please provide us with an image.
Country Of Origin: India',
                'price' => 699.0,
                
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Chocolate Truffle Delicious Cake Half kg Eggless',
                'slug' => 'chocolate-truffle-delicious-cake-half-kg-eggless',
                'description' => 'Product Details:

Cake Flavour- Truffle
Version- Eggless
Shape- Round
Weight: 500 gm
Net Quantity: 1 Cake
Diameter: 7.5 inch
Country Of Origin: India
Serves: 4-6 People
Ingredients:

Chocolate premix, Refined oil, Breakfast Sugar, Chocolate Truffle Base, Dark Chocolate compound, Karonda Cherry, Chocolate Glaze
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box..',
                'price' => 599.0,
                
                'is_active' => true,
                'sort_order' => 4,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Butterscotch Cake Half kg Eggless',
                'slug' => 'butterscotch-cake-half-kg-eggless',
                'description' => 'Product Details:

Cake Flavour- Butterscotch
Version- Eggless
Type of Cake - Cream
Shape- Round
Weight: 500 gm
Net Quantity: 1 Cake
Diameter: 7.5 inch
Country Of Origin: India
Serves: 4-6 People
Ingredients:

Vanilla premix, Refined oil, Breakfast Sugar, Whip topping cream, Dark Chocolate compound, White Chocolate Compound, ButterScotch Crush, Caramel Filling, ButterScotch Nuts, ButterScotch Essence, Color Yellow, Color Orange
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box..',
                'price' => 599.0,
                
                'is_active' => true,
                'sort_order' => 5,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Nutella Royale Cheesecake Eggless',
                'slug' => 'nutella-royale-cheesecake-eggless',
                'description' => 'Experience a slice of heaven with the Nutella Cheesecake a luxurious creation that transports anyone to a world of pure indulgence. Swirls of rich Nutella weave through velvety cream cheese cradled in a buttery golden crust creating a symphony of flavours that s as enchanting as it is irresistible. Perfect for those who revel in decadence this cheesecake is the ultimate gift transforming any moment into a celebration of refined taste and indulgent delight.
Product Details:

Flavour : Nutella Cheesecake
Weight : 500gm
Cake version : Eggless
Cake Type : Cream
Serves: 4-6 people
Size: 15.24 cm approx
Net Quantity- 1
Country Of Origin: India',
                'price' => 1399.0,
                
                'is_active' => true,
                'sort_order' => 6,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Floral Vanilla Cream Cake Half Kg Eggless',
                'slug' => 'floral-vanilla-cream-cake-half-kg-eggless',
                'description' => 'Product Details:-

Cake Flavour- Vanilla
Version- Eggless
Type of Cake- Cream Cake
Weight- Half Kg
Shape- Round
Serves- 4-6 People
Size: 15 cm (approx)
Net Quantity- 1
Country of Origin- India
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box.',
                'price' => 625.0,
                
                'is_active' => true,
                'sort_order' => 7,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Fruit Overload Cake Half Kg',
                'slug' => 'fruit-overload-cake-half-kg',
                'description' => 'Product Details:

Cake Flavour- Pineapple Fruit Cake
Type of Cake- Cream
Shape- Round
Weight: 500 gm
Net Quantity: 1 Cake
Diameter: 7.5 inch
Country Of Origin: India
Serves: 4-6 People
Ingredients:

Vanilla premix, Refined oil, Breakfast Sugar, Whip topping cream, Mix fruit Essence, Mix Fruit Cocktail, White Chocolate Compound, Corn flake, Karonda Cherry, Papaya, Apple, Kiwi,Neutral Glaze
Please Note:

The above mentioned weight is for the Cake only. The sweet added to the cake is not added in the weight.
The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box..',
                'price' => 749.0,
                
                'is_active' => true,
                'sort_order' => 8,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Divine Mango Cream Cake',
                'slug' => 'divine-mango-cream-cake',
                'description' => 'Get ready to indulge a mango lover with this sinfully delicious cake This exquisite Divine Mango Cream Cake is a true celebration of the tropical fruits irresistible flavour. With each decadent slice, they will experience a burst of juicy mango goodness that will transport their taste buds to paradise. Here is a gift that promises pure mango bliss.
Product Details:

Type of cake: Cream cake
Flavour: Mango
Weight: Half kg
Shape- round
Size: 15 cm (approx)
Serves- 4 to 6 people
Cake version: Contains egg
Net Quantity- 1
Country of Origin- India',
                'price' => 749.0,
                
                'is_active' => true,
                'sort_order' => 9,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Creamy Mango Delight Cake',
                'slug' => 'creamy-mango-delight-cake',
                'description' => 'With its vibrant yellow hue and tantalising aroma, the Creamy Mango Delight Cake is sure to captivate the senses from the very first glance Whether its a birthday, anniversary, or any special occasion, this cream cake is sure to bring joy and sweetness to any celebration. A perfect treat for mango lovers who can\'t resist the sweet and tangy taste of this fruit.
Product Details:

Type of cake: Cream cake
Flavour- Mango
Weight: Half kg
Shape: Round
Size: 15 cm (approx)
Serves- 4 to 6 people
Cake version: Contains egg
Net Quantity- 1
Country of Origin- India',
                'price' => 749.0,
                
                'is_active' => true,
                'sort_order' => 10,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Chocolate Fruit Gateau Cake- Half kg',
                'slug' => 'chocolate-fruit-gateau-cake--half-kg',
                'description' => 'Product Details:

Cake Flavour- Chocolate
Type of Cake - Cream
Weight- Half Kg
Shape- Round
Serves- 4-6 People
Size: 15 cm (approx)
Net Quantity- 1
Country of Origin- India
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box.
This cake will be garnished with fresh cut fruits as per seasonal availability. The picture is only for representation and the actual fruits used might vary.',
                'price' => 825.0,
                
                'is_active' => true,
                'sort_order' => 11,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Fruit Chocolate Cake Half kg',
                'slug' => 'fruit-chocolate-cake-half-kg',
                'description' => 'Product Details:

Cake Flavour- Chocolate
Type of Cake - Cream
Weight- Half Kg
Shape- Round
Serves- 4-6 People
Size: 15 cm (approx)
Net Quantity- 1
Country of Origin- India
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box.
This cake will be garnished with fresh cut fruits as per seasonal availability. The picture is only for representation and the actual fruits used might vary.',
                'price' => 825.0,
                
                'is_active' => true,
                'sort_order' => 12,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Fresh Fruit Vanilla Cake Half Kg',
                'slug' => 'fresh-fruit-vanilla-cake-half-kg',
                'description' => 'Product Details:

Cake Flavour- Fresh Fruit Vanilla
Type of Cake- Cream
Weight- Half Kg
Shape- Round
Serves- 4-6 People
Size: 15 cm (approx)
Net Quantity- 1
Country of Origin- India
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box.',
                'price' => 825.0,
                
                'is_active' => true,
                'sort_order' => 13,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Dates & Walnuts Mixed Dry Cake 500gms',
                'slug' => 'dates-walnuts-mixed-dry-cake-500gms',
                'description' => 'Product Details:

Cake Flavour- Dates Walnuts
Type of Cake- Eggless Dry Cake
Weight- 500 gms
Net Quantity: 1 Cake
Shape- Round
Serves- 4-6 People
Diameter: 7.5 inch
Candles Knife are not included
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
Country of Origin: India
Ingredients

Ingredients: Calpro Choco Premix, Refined Oil, Bake Magic, Dates, Walnut',
                'price' => 849.0,
                
                'is_active' => true,
                'sort_order' => 14,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Dates & Walnuts Mixed Dry Cake 500 grams',
                'slug' => 'dates-walnuts-mixed-dry-cake-500-grams',
                'description' => 'Product Details:

Cake Flavour- Dates Walnuts
Type of Cake- Eggless Dry Cake
Weight- 500 gms
Net Quantity: 1 Cake
Shape- Round
Serves- 4-6 People
Diameter: 7.5 inch
Candles Knife are not included
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
Ingredients

Ingredients: Calpro Choco Premix, Refined Oil, Bake Magic, Dates, Walnut',
                'price' => 749.0,
                
                'is_active' => true,
                'sort_order' => 15,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Mixed Fruit Delicious Dry Cake 500gms',
                'slug' => 'mixed-fruit-delicious-dry-cake-500gms',
                'description' => 'Product Details:

Cake Flavour- Mix Fruit
Type of Cake- Eggless Dry Cake
Weight- Half Kg
Shape- Round
Serves- 4-6 People
Size: 15 cm (approx)
Candles Knife are not included
Net Quantity- 1
Country of Origin- India
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.',
                'price' => 599.0,
                
                'is_active' => true,
                'sort_order' => 16,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Figs N Honey Dry Cake 500 grams',
                'slug' => 'figs-n-honey-dry-cake-500-grams',
                'description' => 'Product Details:

One Figs Honey Dry Cake
Weight- 500 gms
Dimensions- 15 x 5.5 cms
Shelf Life- 15 Days
Ingredients- Natural Identical Substances Milk, Butter, Figs Honey
Net Quantity- 1
Country of Origin- India
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.',
                'price' => 699.0,
                
                'is_active' => true,
                'sort_order' => 17,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Rose Paradise Chocolate Cake Half Kg',
                'slug' => 'rose-paradise-chocolate-cake-half-kg',
                'description' => 'Product Details:

Cake Flavour- Chocolate
Type of Cake- Cream
Shape- Round
Weight: 500 gm
Net Quantity: 1 Cake
Diameter: 7.5 inch
Country Of Origin: India
Serves: 4-6 People
Ingredients:

Chocolate premix, Refined oil, Breakfast Sugar, Whip topping cream, Chocolate Truffle Base, Dark Chocolate compound, Pink Colour, Blue colour, Dark Chocochips
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box..',
                'price' => 599.0,
                
                'is_active' => true,
                'sort_order' => 18,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Chocolate Caramel Fudge Cake Half Kg',
                'slug' => 'chocolate-caramel-fudge-cake-half-kg',
                'description' => 'Product Details:

Cake Flavour- Caramel
Type of Cake- Cream Cake
Shape- Round
Weight: 500 gm
Net Quantity: 1 Cake
Diameter: 7.5 inch
Country Of Origin: India
Serves: 4-6 People
Ingredients:

Chocolate premix, Refined oil, Breakfast Sugar, Whip topping cream, Chocolate Truffle Base, Dark Chocolate compound, Caramel filling, Oreo Biscuit
Please Note:
The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box.',
                'price' => 625.0,
                
                'is_active' => true,
                'sort_order' => 19,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Butterscotch Crunch Eggless Cake',
                'slug' => 'butterscotch-crunch-eggless-cake',
                'description' => 'Delight in the sweet sophistication of our Butterscotch cream cake, adorned with a heartfelt "Happy Birthday." With its rich butterscotch flavour and creamy layers, its a delectable gift for birthdays. Treat your loved ones to a moment of indulgence and joy with this special creation, a gesture that speaks volumes of love and appreciation. Perfect for anyone who deserves a slice of happiness on their special day.
Product Details:

Flavour: Butterscotch
Weight: Half Kg
Cake version: Eggless
Type of cake: Cream cake
Shape: Round
Serves: 4-6 people
Size: 15 cm (approx)
Net Quantity- 1
Country of Origin- India',
                'price' => 649.0,
                
                'is_active' => true,
                'sort_order' => 20,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Black Forest Bento Cake 250 Gram',
                'slug' => 'black-forest-bento-cake-250-gram',
                'description' => 'Experience the ultimate delight in gifting with our black forest bento cream cake. Rich layers of chocolate and luscious cream, adorned with cherries, create a symphony of flavours. Crafted for 2-3 people to enjoy, its a thoughtful gesture that encapsulates celebration. Give the gift of decadence and joy, a true embodiment of your affection and a perfect way to celebrate special moments.
Product Details:

Flavour: Black forest
Type of Cake :Cream Cake
Shape : Round
Cakes Version : Contains Egg
Weight: 250 gm
Net Quantity: 1 Cake
Diameter: 5 inch
Country Of Origin: India
Serves: 2-3 People
Ingredients:

Chocolate Sponge, Breakfast sugar, Whipped topping Cream, Chocolate Truffle Base, Dark Chocolate compound.',
                'price' => 399.0,
                
                'is_active' => true,
                'sort_order' => 21,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Red Velvet Fresh Cream Cake Half kg Eggless',
                'slug' => 'red-velvet-fresh-cream-cake-half-kg-eggless',
                'description' => 'Product Details:

Cake Flavour- Red Velvet
Version- Eggless
Type of Cake - Cream
Shape- Round
Weight: 500 gm
Net Quantity: 1 Cake
Diameter: 7.5 inch
Country Of Origin: India
Serves: 4-6 People
Ingredients:

Red Velvet Premix, Refined oil, Breakfast Sugar, Whip Cream, Cream Cheese, Tamato red colour, Red Velvet Sponge crumble
Please Note:

The cake stand, cutlery accessories used in the image are only for representation purposes. They are not delivered with the cake.
This cake is hand delivered in a good quality cardboard box..',
                'price' => 749.0,
                
                'is_active' => true,
                'sort_order' => 22,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
    [
                'category_id' => 1,
                
                'customer_id' => 1,
                'name' => 'Chocolate Trio Cake- Half Kg',
                'slug' => 'chocolate-trio-cake--half-kg',
                'description' => 'Treat someone special to our Chocolate Trio Cake, a symphony of decadence featuring layers of rich chocolate cake, velvety ganache, and silky chocolate mousse. Perfect for the chocolate connoisseur in your life, this indulgent delight is a gift of pure bliss. Its unique combination of chocolate flavours and luxurious texture makes it an unforgettable choice for anyone with a sweet tooth craving luxury.
Product Details:

Flavour: Chocolate trio cake
Weight: Half Kg
Cake version: Contains egg
Type of cake: cream cake
Shape: Round
Serves: 4-6 people
Size: 15 cm (approx)
Net Quantity: 1
Country Of Origin: India
FSSAI License No. 10019011006502',
                'price' => 699.0,
                
                'is_active' => true,
                'sort_order' => 23,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],


        ];

        DB::table('products')->upsert($rows, ['slug'], ['updated_at']);
    }
}
