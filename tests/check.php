<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
$root=dirname(__DIR__);
function check(bool $ok,string $label): void { if(!$ok)throw new RuntimeException($label);echo "OK: $label\n"; }
$categories=new App\Repositories\JsonCategoryRepository($root.'/dataset/categories.json');
$products=new App\Repositories\JsonProductRepository($root.'/dataset/products.json',$categories);
check($products->find(1)!==null && $products->find(99999)===null,'Поиск id');

$_SESSION=[];$cart=new App\Services\CartService($products);
foreach(jsonData($root.'/dataset/cart_scenarios.json') as $case){
    $_SESSION['cart']=[];
    foreach($case['steps'] as $step){$parts=explode(':',$step);$id=(int)$parts[1];match($parts[0]){'add'=>$cart->add($id),'remove'=>$cart->remove($id),'set'=>$cart->update($id,(int)$parts[2])};}
    check(($_SESSION['cart']??[])==$case['expected'],implode(', ',$case['steps']));
}
$cart->clear();$cart->add(1);check($cart->total()===900,'Итог');

$validator=new App\Services\OrderValidator();$methods=jsonData($root.'/dataset/delivery_methods.json');
foreach(jsonData($root.'/dataset/order_cases.json') as $case)check(($validator->validate($case['input'],$methods)===[])===$case['valid'],$case['case']);
check(isset($validator->validate(['name'=>'Иван','email'=>'ivan@example.test','delivery'=>'unknown'],$methods)['delivery']),'Неизвестная доставка');
foreach(jsonData($root.'/dataset/security_cases.json') as $case){
 if(isset($case['input']))check(!str_contains(e($case['input']),'<script>'),'escaped');
 if(isset($case['qty']))check(!$cart->update(1,$case['qty']),'rejected');
 if(isset($case['product_id']))check(!$cart->add($case['product_id']),'not_found');
}
$router=new App\Core\Router($root.'/dataset/routes.csv');$router->add('GET','/cart','CartController','index');$router->add('POST','/cart/add','CartController','add');
$h=fopen($root.'/dataset/route_tests.csv','rb');fgetcsv($h,0,';','"','');while(($row=fgetcsv($h,0,';','"',''))!==false){[$method,$path,$status]=$row;check(($router->dispatch($method,$path)!==null)===((int)$status!==404),$method.' '.$path.' (регистрация маршрута)');}fclose($h);
