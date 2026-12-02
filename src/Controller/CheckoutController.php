<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Models\OrderData;
use App\Services\CartService;
use App\Services\OrderValidator;
use App\Repositories\JsonOrderRepository;
final class CheckoutController {
    public function __construct(private CartService $cart,private OrderValidator $validator,private JsonOrderRepository $orders,private array $methods) {}
    public function form(): array {
        $errors=$_SESSION['checkout_errors']??[];$old=$_SESSION['checkout_old']??[];
        unset($_SESSION['checkout_errors'],$_SESSION['checkout_old']);
        return \render('checkout/form',['title'=>'Оформление заказа','errors'=>$errors,'old'=>$old,'deliveryMethods'=>$this->methods,'lines'=>$this->cart->lines(),'total'=>$this->cart->total()]);
    }
    public function submit(): never {
        $input=[];foreach(['name','email','address','delivery'] as $key)$input[$key]=\input($_POST,$key);
        $errors=$this->validator->validate($input,$this->methods);
        if(!$this->cart->lines())$errors['cart']='Корзина пуста.';
        if($errors){$_SESSION['checkout_errors']=$errors;$_SESSION['checkout_old']=$input;\redirect('/checkout');}
        $deliveryPrice=0;foreach($this->methods as $method)if($method['id']===$input['delivery'])$deliveryPrice=(int)$method['price'];
        $items=array_map(static fn($line)=>['product_id'=>$line['product']->id,'name'=>$line['product']->name,'price'=>$line['product']->price,'quantity'=>$line['quantity']],$this->cart->lines());
        $order=new OrderData($input['name'],$input['email'],$input['address'],$input['delivery'],$items,$this->cart->total()+$deliveryPrice);
        $id=$this->orders->create($order);$this->cart->clear();$_SESSION['order_ids'][]=$id;
        \redirect('/order-success?id='.$id);
    }
    public function success(): array {
        $id=\number($_GET,'id');$order=in_array($id,$_SESSION['order_ids']??[],true)?$this->orders->find($id):null;
        if(!$order)return \render('not-found',['title'=>'Заказ не найден'],404);
        $deliveryName='';foreach($this->methods as $method)if($method['id']===$order['delivery_id'])$deliveryName=$method['title'];
        return \render('checkout/success',['title'=>'Заказ оформлен','order'=>$order,'deliveryName'=>$deliveryName]);
    }
}
