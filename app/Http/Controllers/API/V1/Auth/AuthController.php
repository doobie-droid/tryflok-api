<?php

namespace App\Http\Controllers\API\V1\Auth;

use App\Constants\Roles;
use App\Events\User\ConfirmEmail as ConfirmEmailEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResourceWithSensitive;
use App\Models\Otp;
use App\Models\User;
use App\Notifications\User\ForgotPassword as ForgotPasswordNotification;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Jobs\Users\SendEmailToReferrer as SendEmailToReferrerJob;
use Illuminate\Support\Facades\Cookie;
use App\DTOs\Auth\Requests\LoginDTO;
use App\DTOs\Auth\Requests\ResetPasswordDTO;
use App\DTOs\Auth\Requests\RegisterDTO;
use App\DTOs\Auth\Requests\LoginViaOtpDTO;
use App\DTOs\Auth\Requests\SocialSignInDTO;
use App\Interactors\Auth\LoginInteractor;
use App\Interactors\Auth\ResetPasswordInteractor;
use App\Interactors\Auth\RegisterInteractor;
use App\Interactors\Auth\SocialSignInInteractor;

class AuthController extends Controller
{
     /**
     * @OA\Post(
     *      path="/auth/login",
     *      operationId="loginUser",
     *      tags={"Auth"},
     *      summary="Login user",
     *      description="Logs in user",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/LoginRequest")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="User logged in successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="user",
     *                           ref="#/components/schemas/User"
     *                         ),
     *                      @OA\Property(
     *                           property="token",
     *                           type="string",
     *                           description="JWT authentication token"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */
    
    public function login(Request $request)
    {   
            $loginDTO = new LoginDTO($request->all());
            if (! (
                    Auth::attempt(['email' => $loginDTO->username, 'password' => $loginDTO->password]) || 
                    Auth::attempt(['username' => $loginDTO->username, 'password' => $loginDTO->password])
                )
            ) {
                return $this->respondBadRequest('User credentials do not match our record');
            }

            $user = LoginInteractor::execute($loginDTO);

            if ($user == null) {
                return $this->respondBadRequest('Your email has not been verified. Click the verification link in your email to continue');
            }

            return $this->respondWithSuccess('Login successful', [
                'user' => new UserResourceWithSensitive($user),
                'token' => JWTAuth::fromUser(Auth::user()),
            ]);
    }

    /**
     * @OA\Post(
     *      path="/auth/register",
     *      operationId="register",
     *      tags={"Auth"},
     *      summary="Register a new user",
     *      description="register a new user",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/RegisterRequest")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Registration successful",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="user",
     *                           ref="#/components/schemas/User"
     *                         ),
     *                      @OA\Property(
     *                           property="token",
     *                           type="string",
     *                           description="JWT authentication token"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function register(Request $request)
    {
        $registerDTO = new RegisterDTO($request->all());
        $registerInteractor = RegisterInteractor::execute($registerDTO);

        $user = User::with('roles', 'profile_picture', 'wallet', 'paymentAccounts', 'referrer')->withCount('digiversesCreated')->where('id', $registerInteractor['user']->id)->first();
        return $this->respondWithSuccess('Registration successful', [
            'user' => new UserResourceWithSensitive($user),
            'token' => $registerInteractor['token'],
        ]);
    }

    /**
     * @OA\Post(
     *      path="/auth/social-sign-in",
     *      operationId="socialSignIn",
     *      tags={"Auth"},
     *      summary="Social Sign in",
     *      description="Social Sign in",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/SocialSignInRequest")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Registration successful",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="user",
     *                           ref="#/components/schemas/User"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function socialMediaSignIn(Request $request)
    {
        $socialSignInDTO = new SocialSignInDTO($request->all());

        $socialIsValid = false;
        $picture = null;
        $name = $socialSignInDTO->name;
        $email = $socialSignInDTO->email;
        //verify the request
        switch ($socialSignInDTO->provider) {
            case 'google':
                $iosAppClientId = config('services.google.ios_client_id');
                $androidAppClientId = config('services.google.android_client_id');
                $webClientId = config('services.google.web_client_id');
                if ($socialSignInDTO->sign_in_source === 'ios') {
                    $client_id = $iosAppClientId;
                } elseif ($socialSignInDTO->sign_in_source === 'android') {
                    $client_id = $androidAppClientId;
                } else {
                    $client_id = $webClientId;
                }
                $client = new \Google_Client(['client_id' => $client_id ]);
                $payload = $client->verifyIdToken($socialSignInDTO->id_token);
                if ($payload) {
                    $socialIsValid = true;
                    $picture = $payload['picture'];
                }
                break;
            case 'apple':
                $apiClient = new Client([
                    'base_uri' => 'https://appleid.apple.com/auth/',
                ]);
                $response = $apiClient->request('GET', 'keys');
                $data = json_decode($response->getBody()->getContents(), true);
                try {
                    $decode = JWT::decode($socialSignInDTO->id_token, JWK::parseKeySet($data), [ 'RS256' ]);
                    $email = $decode->email;
                    $socialIsValid = true;
                } catch (\Exception $exception) {
                    Log::error($exception);
                }
                break;
            default:
                return $this->respondBadRequest('Invalid social media provider supplied');
        }

        if (! $socialIsValid) {
            return $this->respondBadRequest('An invalid token was supplied');
        }

        $socialSignInInteractor = SocialSignInInteractor::execute($socialSignInDTO);
            
        $user = User::with('roles', 'profile_picture', 'wallet', 'paymentAccounts', 'referrer')->withCount('digiversesCreated')->where('id', $socialSignInInteractor['user']->id)->first();
        $wallet = $user->wallet()->first();
        if (is_null($wallet)) {
            $user->wallet()->create([]);
        }
        return $this->respondWithSuccess('Registration successful', [
            'user' => new UserResourceWithSensitive($user),
            'token' => $socialSignInInteractor['token'],
        ]);
    }

    /**
     * @OA\Post(
     *      path="/auth/otp-login",
     *      operationId="OtpLogin",
     *      tags={"Auth"},
     *      summary="Login Via OTP",
     *      description="Login Via OTP",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/LoginViaOtpRequest")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Login successful",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="user",
     *                           ref="#/components/schemas/User"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */
  
    public function loginViaOtp(Request $request)
    {
        $loginViaOtpDTO = new LoginViaOtpDTO($request->all());

        $otp = Otp::where('code', $loginViaOtpDTO->code)->where('purpose', 'authentication')->first();

        if (is_null($otp)) {
            return $this->respondBadRequest('Invalid OTP provided');
        }

        if ($otp->expires_at->lt(now())) {
            return $this->respondBadRequest('Access code has expired');
        }

        $otp->expires_at = now();//expire the token since it has been used
        $otp->save();
        $token = JWTAuth::fromUser($otp->user);
        $user = User::with('roles', 'profile_picture', 'wallet', 'paymentAccounts', 'referrer')->withCount('digiversesCreated')->where('id', $otp->user->id)->first();
        if (is_null($user->wallet()->first())) {
            $user->wallet()->create([]);
        }
        return $this->respondWithSuccess('Login successful', [
            'user' => new UserResourceWithSensitive($user),
            'token' => $token,
        ]);
    }

    /**
     * @OA\Patch(
     *      path="/account/token",
     *      operationId="refreshToken",
     *      tags={"Account"},
     *      summary="Refresh Token ",
     *      description="Refresh Token",
     *      @OA\Response(
     *          response=200,
     *          description="Token refreshed successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="user",
     *                           ref="#/components/schemas/User"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function refreshToken(Request $request)
    {
        $user = User::with('roles', 'profile_picture', 'wallet', 'paymentAccounts', 'referrer')->withCount('digiversesCreated')->where('id', $request->user()->id)->first();
        if (! $user) {
            return $this->respondBadRequest('User not found'); 
        }
        return $this->respondWithSuccess('Token refreshed successfully', [
            'user' => new UserResourceWithSensitive($user),
            'token' => auth()->refresh(),
        ]);
    }

    /**
     * @OA\Patch(
     *      path="/auth/password/forgot",
     *      operationId="forgotPassword",
     *      tags={"Auth"},
     *      summary="Forgot Password",
     *      description="Forgot Password",
     *      @OA\Response(
     *          response=200,
     *          description="Thank you, an email would be sent to your shortly",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="user",
     *                           ref="#/components/schemas/User"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function forgotPassword(Request $request)
    {
        $user = User::where('email', $request->email)->first();
        if (! $user) {
            return $this->respondBadRequest('User not found'); 
        }

        $user->password_token = Str::random(32);
        $user->save();
        $user->notify(new ForgotPasswordNotification($user));

        return $this->respondWithSuccess('Thank you, an email would be sent to your shortly');
    }

    /**
     * @OA\Patch(
     *      path="/auth/password/reset",
     *      operationId="resetPassword",
     *      tags={"Auth"},
     *      summary="Reset Password",
     *      description="Reset Password",
     *      @OA\Response(
     *          response=200,
     *          description="Password reset successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="user",
     *                           ref="#/components/schemas/User"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function resetPassword(Request $request)
    {
        $resetPasswordDTO = new ResetPasswordDTO($request->all());
        $resetPasswordInteractor = ResetPasswordInteractor::execute($resetPasswordDTO);
        
        if (! is_null($resetPasswordInteractor['user']))
        {        
            return $this->respondWithSuccess('Password reset successfully', [
                'user' => new UserResourceWithSensitive($user),
                'token' => $resetPasswordInteractor['token'],
            ]);
        } else {
            return $this->respondBadRequest('Token has expired');
        }
    }

    /**
     * @OA\Patch(
     *      path="/auth/email",
     *      operationId="verifyEmail",
     *      tags={"Auth"},
     *      summary="Verify Email",
     *      description="Verify Email",
     *      @OA\Response(
     *          response=200,
     *          description="Email verified successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="user",
     *                           ref="#/components/schemas/User"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function verifyEmail(Request $request)
    {
        $user = User::with('roles', 'profile_picture', 'wallet', 'paymentAccounts', 'referrer')->where('email_token', $request->token)->first();
        if ($user) {
            $user->email_verified = 1;
            $user->email_token = '';
            $user->save();
            return $this->respondWithSuccess('Email verified successfully', ['user' => new UserResourceWithSensitive($user), 'token' => JWTAuth::fromUser($user)]);
        } else {
            return $this->respondBadRequest('Token has expired');
        }
    }

    /**
     * @OA\Get(
     *      path="/auth/unauthenticated",
     *      operationId="respondUnauthenticated",
     *      tags={"Auth"},
     *      summary="Respond Unauthenticated",
     *      description="Responds unauthenticated",
     *      @OA\Response(
     *          response=401,
     *          description="Invalid token provided",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="user",
     *                           ref="#/components/schemas/User"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function respondUnauthenticated()
    {
        return $this->respondUnauthorized('Invalid token provided');
    }
}
