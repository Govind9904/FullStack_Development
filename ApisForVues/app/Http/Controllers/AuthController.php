<?php

namespace App\Http\Controllers;

use App\Models\CroppedVideo;
use App\Models\FileUpload;
use App\Models\MergedVideo;
use App\Models\People;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;



class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), ([
            'first_name' => 'required|string|max:255',
            'last_name'  => 'required|string|max:255',
            'email'      => 'required|email|unique:users,email',
            'contact_no' => 'required|string|unique:users,contact_no',
            'password'   => 'required|string|min:6|confirmed',
        ]));

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::create([
            'first_name' => $request->first_name,
            'last_name'  => $request->last_name,
            'email'      => $request->email,
            'contact_no' => $request->contact_no,
            'password'   => $request->password,
        ]);


        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'User registered successfully',
            'user'    => $user,
            'token'   => $token,
        ]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $credentials = $request->only('email', 'password');

        // Attempt authentication
        if (!Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Get authenticated user
        $user = Auth::user();

        // Create API token
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user'    => $user,
            'token'   => $token,
        ]);
    }
    // Show
    public function show()
    {
        $users = People::all();

        return response()->json([
            'meassage' => 'Get Users Succesfully',
            'status' => 200,
            'users' => $users
        ]);
    }

    // Create

    public function create(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'contact_no' => 'required',
            'occupation' => 'required|string|max:100',
        ]);

        $user = People::create($validated);

        return response()->json([
            'message' => 'User created successfully!',
            'data' => $user,
        ], 201);
    }

    // Delete 

    public function delete($id)
    {
        People::findOrFail($id)->delete();

        return response()->json([
            'message' => "User with ID {$id} deleted successfully"
        ]);
    }

    // Edit 

    public function edit(Request $request, $id)
    {
        $editUser = People::find($id);
        if (!$editUser) {
            return response()->json(['message' => 'User not found'], 404);
        }

        // Return user details as JSON
        return response()->json($editUser);
    }

    // Update

    public function update(Request $request)
    {
        $updateUser = People::find($request->id);

        if (!$updateUser) {
            return response()->json([
                "status" => false,
                "code" => 404,
                "message" => "User Not Found"
            ]);
        }

        $updateUser->first_name = $request->first_name;
        $updateUser->middle_name = $request->middle_name;
        $updateUser->last_name = $request->last_name;
        $updateUser->contact_no = $request->contact_no;
        $updateUser->occupation = $request->occupation;

        $updateUser->save();

        return response()->json([
            "status" => true,
            "code" => 200,
            "message" => "User updated successfully",
            "data" => $updateUser
        ]);
    }

    public function upload(Request $request)
    {
        try {
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $filename = time() . "_" . $file->getClientOriginalName();
                $file->move(public_path('uploads'), $filename);

                $fileUpload = FileUpload::create([
                    'file_path' => 'uploads/' . $filename
                ]);

                return response()->json([
                    'status' => true,
                    'message' => 'File uploaded successfully!',
                    'file' => $fileUpload->file_path
                ]);
            } else {
                return response()->json([
                    'status' => false,
                    'message' => 'No file selected!'
                ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function fetchVideo()
    {
        // Get the latest uploaded video
        $file = FileUpload::latest()->first();

        if (!$file) {
            return response()->json(['error' => 'No video found'], 404);
        }

        $path = public_path($file->file_path);

        if (!file_exists($path)) {
            return response()->json(['error' => 'File not found'], 404);
        }

        // Serve binary directly as video/mp4
        return response()->file($path, [
            'Content-Type' => 'video/mp4',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }


    public function crop(Request $request)
    {
        $request->validate([
            'video_url' => 'required|file|mimes:mp4,webm,mov,avi|max:512000', // up to ~500MB
            'start' => 'required|numeric|min:0',
            'end' => 'required|numeric|min:0',
        ]);

        $file = $request->file('video_url');
        $start = $request->input('start');
        $end = $request->input('end');

        if ($end <= $start) {
            return response()->json(['error' => 'End time must be greater than start time'], 422);
        }

        // Save uploaded file temporarily
        $originalPath = $file->storeAs('videos', time() . '.' . $file->getClientOriginalExtension(), 'public');
        $inputPath = storage_path('app/public/' . $originalPath);

        $outputPath = public_path( time() . '.mp4');
        $duration = $end - $start;

        // Run ffmpeg command
        $process = new \Symfony\Component\Process\Process([
            'ffmpeg',
            '-i',
            $inputPath,
            '-ss',
            $start,
            '-t',
            $duration,
            '-c:v',
            'libx264',
            '-c:a',
            'aac',
            '-strict',
            '-2',
            $outputPath
        ]);

        try {
            $process->mustRun();
        } catch (\Symfony\Component\Process\Exception\ProcessFailedException $exception) {
            return response()->json(['error' => 'FFmpeg failed', 'details' => $exception->getMessage()], 500);
        }
        $croppedUrl = asset(basename($outputPath));

        CroppedVideo::create([
            'original_filename' => $file->getClientOriginalName(),
            'cropped_filename' => $outputPath,
            'cropped_url' => $croppedUrl,
            'start_time' => $start,
            'end_time' => $end,
        ]);

        return response()->json([
            'message' => 'Video cropped successfully',
            'cropped_video' => asset('cropped_' . basename($outputPath))
        ]);
    }

    // get All Cropped Videos
    public function allCroppedVideos()
    {
        $videos = CroppedVideo::all();
        return response()->json($videos);
    }

    public function getMergedVideos()
    {
        $mergeVideos = MergedVideo::all();
        return response()->json($mergeVideos);
    }


    public function mergeVideos(Request $request)
    {
        $request->validate([
            'video1' => 'required|file|mimetypes:video/mp4,video/avi,video/mov,video/mpeg,video/quicktime,video/x-msvideo,video/x-flv,video/webm,video/ogg',
            'video2' => 'required|file|mimetypes:video/mp4,video/avi,video/mov,video/mpeg,video/quicktime,video/x-msvideo,video/x-flv,video/webm,video/ogg',
        ]);


        $video1 = $request->file('video1');
        $video2 = $request->file('video2');
 
        // 🗂 Save both uploaded videos in storage/app/public/videos
        $path1 = $video1->storeAs('videos', uniqid() . '_1.' . $video1->getClientOriginalExtension(), 'public');
        $path2 = $video2->storeAs('videos', uniqid() . '_2.' . $video2->getClientOriginalExtension(), 'public');

        // 🔗 Absolute paths for FFmpeg
        
        $fullPath1 = storage_path('app/public/' . $path1);
        $fullPath2 = storage_path('app/public/' . $path2);

        // 🧾 Output setup
        $storagePath = storage_path('app/public/videos/');
        $outputFile = 'merged_' . uniqid() . '.mp4';
        $outputPath = $storagePath . $outputFile;

        // ✅ Create list.txt file for FFmpeg concat
        $listFile = $storagePath . 'list.txt';
        $listContent = "file '" . $fullPath1 . "'\nfile '" . $fullPath2 . "'";
        file_put_contents($listFile, $listContent);

        // ✅ Path to FFmpeg
        $ffmpeg = '/usr/bin/ffmpeg'; // use `which ffmpeg` to verify path

        // ✅ Merge command
        $command = "$ffmpeg -f concat -safe 0 -i \"$listFile\" -c copy \"$outputPath\" 2>&1";
        exec($command, $output, $status);

        if ($status !== 0 || !file_exists($outputPath)) {
            return response()->json([
                'success' => false,
                'error' => 'FFmpeg merge failed',
                'details' => $output
            ], 500);
        }

        // ✅ Save to database
        $video = \App\Models\MergedVideo::create([
            'file_name' => $outputFile,
            'file_path' => 'videos/' . $outputFile, // relative path for public storage
        ]);

        // ✅ Return JSON with public URL
        return response()->json([
            'success' => true,
            'message' => 'Videos merged successfully!',
            'merged_video_url' => asset('storage/videos/' . $outputFile),
            'file_name' => $video->file_name
        ], 200);
    }
}
