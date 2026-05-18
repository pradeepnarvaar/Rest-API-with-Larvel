<?php

namespace App\Http\Controllers\API;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\JWT;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;



class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
        ]);

        $token = Auth::guard('api')->login($user);

        return response()->json([
            'status' => true,
            'message' => 'User Registered Successfully',
            'token' => $token,
            'user' => $user
        ]);
    }
    // Login API
    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        if (!$token = Auth::guard('api')->attempt($credentials)) {

            return response()->json([
                'status' => false,
                'message' => 'Invalid Credentials'
            ], 401);
        }

        // authenticated user
        $user = Auth::guard('api')->user();

        // save token
        User::where('id', $user->id)->update([
            'token' => $token
        ]);

        return response()->json([
            'status' => true,
            'token' => $token,
            'user' => $user
        ]);
    }


    // Logout API
    public function logout()
    {
        $user = Auth::guard('api')->user();

        User::where('id', $user->id)->update([
            'token' => null
        ]);

        Auth::guard('api')->logout();

        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully'
        ]);
    }

    // Profile API
    public function profile(Request $request)
    {
        try {

            $user = JWTAuth::parseToken()->authenticate();

            // Update mobile no 
            $m_no = $request->input('mobile_no');

            $validator = Validator::make($request->all(), [
                'mobile_no' => 'required|regex:/^[6-9]\d{9}$/',
            ]);

            // Check Validation
            if ($validator->fails()) {

                return response()->json([
                    'status' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            User::where('id', $user->id)->update([
                'mobile_no' => $m_no
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Profile Updated Succefully',
                'id' => $user,

            ]);
        } catch (\Tymon\JWTAuth\Exceptions\TokenInvalidException $e) {

            return response()->json([
                'status' => false,
                'message' => 'Token is Invalid'
            ], 401);
        } catch (\Tymon\JWTAuth\Exceptions\TokenExpiredException $e) {

            return response()->json([
                'status' => false,
                'message' => 'Token is Expired'
            ], 401);
        } catch (\Exception $e) {

            return response()->json([
                'status' => false,
                'message' => 'Authorization Token not found'
            ], 401);
        }
    }
}
