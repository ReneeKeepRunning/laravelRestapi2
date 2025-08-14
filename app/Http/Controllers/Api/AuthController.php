<?php
namespace App\Http\Controllers\Api;

use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Support\Facades\Hash;
use JWTAuth;
use Validator;
use DB;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\JWTException;

//please check AdminController.php

class AuthController extends Controller
{
    public function adminAdd(Request $request)
    {
        #write your code for Add Admin here...
		#model name = Users
		#table name = users
		#table fields = id,name,email,password,remember_token,created_at,updated_at
		#all fields are required
        //name email password
        $validation = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users',
            'password' => 'required',
        ]);

        $user = User::create([
            'name'=>$validation["name"],
            'email'=>$validation["email"],
            // 'password'=> password_hash($validation['password'],PASSWORD_BCRYPT)
            'password'=>Hash::make($validation['password'])
        ]);

        return response()->json($user, 201);
    }

public function login(Request $request){

        $request->validate([
            'email' => 'required|email',
            'password' =>'required',
        ]);

        $user= User::where('email', $request->email)->first();
        if(!$user){
            return response()->json(["error"=>"No user found"],401);
        }
        // if(!password_verify($request->password, $user->password)){
        //     return response()->json(["error"=>"password not matched"],401);
        // }

        if(!Hash::check($request->password, $user->password)){
            return response()->json(['error'=>'invalid user'],401);
        }

        // $payload=[
        //     'sub'=>$user->id,
        //     'name'=>$user->name,
        //     'iat'=>time(),
        //     'exp'=>time()+3600,
        // ];

        // $jwt =JWT::encode($payload, this->JWT_SECRET, 'HS256');

        // return response()->json([
        //     'token'=>$jwt,
        //     'user'=>[
        //         'id'=>$user->id,
        //         'name'=>$user->name,
        //         'email'=>$user->email
        //     ]
        //     ],200)

        $token = JWTAuth::fromUser($user);
        return response()->json(['token'=>$token],200);
        }

    public function newsAdd(Request $request)
    {
        #write your code for Admin add news here...
        #model name = News,Users
        #table name = news,user
        #table fields = id,userid,publisher,description,title,clicks,trendRate
        #all fields are required
         try {
            $user = JWTAuth::parseToken()->authenticate();
        } catch (TokenExpiredException $e) {
            return response()->json(['error' => 'Token expired'], 401);
        } catch (TokenInvalidException $e) {
            return response()->json(['error' => 'Token invalid'], 401);
        } catch (JWTException $e) {
            return response()->json(['error' => 'Token absent'], 401);
        }

        $validation = $request->validate([
            'publisher'=>'required|string',
            'description'=>'required|string',
            'title'=>'required|string',
            'clicks'=>'required|integer',
            'trendRate'=> 'required|integer',
        ]);

        $news= News::create([
            'userid'=>$user->id,
            'publisher'=>$validation['publisher'],
            'description'=>$validation['description'],
            'title'=>$validation['title'],
            'clicks'=>$validation['clicks'],
            'trendRate'=>$validation['trendRate'],
        ]);

        return response()->json($news,201);

	
}
    public function newsDelete(Request $request){
        try{
            $user=JWTAuth::parseToken()->authenticate();
        }catch($e){
            return response()->json(['error'=>'something wrong with auth'],401);
        }

        $request->validate([
            'id'=>'required|integer|exists:news,id'
        ]);

        $news = News::find($request->id);

        if(!$news){
            return response()->json(['error'=>'news not found'],404);
        }

        if($news->userid!==$user->id){
            return response()->json(['error'=>'no auth'],403);
        }

        $news->delete();
        return response()->json([
            'message'=> 'a news deleted successfully',
            'news_id'=>$request->id
        ],200);
    }

}