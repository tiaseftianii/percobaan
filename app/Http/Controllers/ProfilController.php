<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use App\Models\User;
use App\Models\Surat;
use App\Models\LogActivity;

class ProfileController extends Controller
{
    /**
     * Display the user's profile.
     */
    public function index()
    {
        $user = Auth::user();
        
        // Get user's surat statistics
        $totalSurat = Surat::where('user_id', $user->id)->count();
        $suratProses = Surat::where('user_id', $user->id)
            ->where('status', 'proses')
            ->count();
        $suratSelesai = Surat::where('user_id', $user->id)
            ->where('status', 'selesai')
            ->count();
        $suratDitolak = Surat::where('user_id', $user->id)
            ->where('status', 'ditolak')
            ->count();
        
        // Calculate average process time
        $completedSurat = Surat::where('user_id', $user->id)
            ->where('status', 'selesai')
            ->whereNotNull('tanggal_pengajuan')
            ->whereNotNull('tanggal_selesai')
            ->get();
        
        $averageProcessTime = 0;
        if ($completedSurat->count() > 0) {
            $totalDays = 0;
            foreach ($completedSurat as $surat) {
                $days = $surat->tanggal_pengajuan->diffInDays($surat->tanggal_selesai);
                $totalDays += $days;
            }
            $averageProcessTime = round($totalDays / $completedSurat->count());
        }
        
        // Get recent activities
        $recentActivities = LogActivity::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();
        
        // Get user's sessions
        $sessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderBy('last_activity', 'desc')
            ->get();
        
        // Format session data
        $formattedSessions = [];
        foreach ($sessions as $session) {
            $payload = unserialize(base64_decode($session->payload));
            $userAgent = $this->parseUserAgent($session->user_agent);
            
            $formattedSessions[] = [
                'id' => $session->id,
                'ip_address' => $session->ip_address,
                'last_activity' => date('d/m/Y H:i', $session->last_activity),
                'device' => $userAgent['device'] ?? 'Unknown',
                'browser' => $userAgent['browser'] ?? 'Unknown',
                'platform' => $userAgent['platform'] ?? 'Unknown',
                'is_current' => $session->id === session()->getId(),
            ];
        }
        
        // Get notification settings
        $notificationSettings = json_decode($user->notification_settings ?? '{
            "email_notifications": true,
            "push_notifications": true,
            "status_updates": true,
            "newsletters": false
        }', true);
        
        // Get user preferences
        $preferences = json_decode($user->preferences ?? '{
            "language": "id",
            "theme": "light",
            "timezone": "WIB"
        }', true);
        
        return view('profile', compact(
            'user',
            'totalSurat',
            'suratProses',
            'suratSelesai',
            'suratDitolak',
            'averageProcessTime',
            'recentActivities',
            'formattedSessions',
            'notificationSettings',
            'preferences'
        ));
    }

    /**
     * Update the user's profile information.
     */
    public function update(Request $request)
    {
        $user = Auth::user();
        
        $validator = Validator::make($request->all(), [
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'tanggal_lahir' => ['required', 'date'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'agama' => ['nullable', 'string', 'max:20'],
            'status_pernikahan' => ['nullable', 'string', 'max:20'],
            'pekerjaan' => ['nullable', 'string', 'max:50'],
            'alamat' => ['required', 'string'],
            'no_telepon' => ['required', 'string', 'max:15'],
            'golongan_darah' => ['nullable', 'string', 'max:2'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:50'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi',
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
            'email.unique' => 'Email sudah digunakan',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih',
            'alamat.required' => 'Alamat wajib diisi',
            'no_telepon.required' => 'Nomor telepon wajib diisi',
        ]);
        
        if ($validator->fails()) {
            return redirect()->route('profile')
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Terjadi kesalahan dalam pengisian data');
        }
        
        try {
            DB::beginTransaction();
            
            // Store old data for logging
            $oldData = $user->toArray();
            
            // Update user data
            $user->update([
                'nama' => $request->nama,
                'email' => $request->email,
                'tanggal_lahir' => $request->tanggal_lahir,
                'tempat_lahir' => $request->tempat_lahir,
                'jenis_kelamin' => $request->jenis_kelamin,
                'agama' => $request->agama,
                'status_pernikahan' => $request->status_pernikahan,
                'pekerjaan' => $request->pekerjaan,
                'alamat' => $request->alamat,
                'no_telepon' => $request->no_telepon,
                'golongan_darah' => $request->golongan_darah,
                'pendidikan_terakhir' => $request->pendidikan_terakhir,
            ]);
            
            // Log the activity
            LogActivity::create([
                'user_id' => $user->id,
                'action' => 'profile_update',
                'model_type' => User::class,
                'model_id' => $user->id,
                'old_data' => json_encode($oldData),
                'new_data' => json_encode($user->fresh()->toArray()),
                'keterangan' => 'Memperbarui profil pengguna',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            
            DB::commit();
            
            return redirect()->route('profile')
                ->with('success', 'Profil berhasil diperbarui!');
                
        } catch (\Exception $e) {
            DB::rollBack();
            
            return redirect()->route('profile')
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Update the user's profile picture.
     */
    public function updatePhoto(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'foto_profil' => ['required', 'image', 'mimes:jpeg,png,jpg,gif', 'max:5120'], // 5MB max
        ], [
            'foto_profil.required' => 'Foto profil wajib diupload',
            'foto_profil.image' => 'File harus berupa gambar',
            'foto_profil.mimes' => 'Format gambar harus jpeg, png, jpg, atau gif',
            'foto_profil.max' => 'Ukuran gambar maksimal 5MB',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $user = Auth::user();
        
        try {
            DB::beginTransaction();
            
            // Delete old photo if exists
            if ($user->foto_profil && Storage::exists('public/' . $user->foto_profil)) {
                Storage::delete('public/' . $user->foto_profil);
            }
            
            // Store new photo
            $path = $request->file('foto_profil')->store('profile-photos', 'public');
            $user->foto_profil = $path;
            $user->save();
            
            // Log the activity
            LogActivity::create([
                'user_id' => $user->id,
                'action' => 'profile_photo_update',
                'model_type' => User::class,
                'model_id' => $user->id,
                'keterangan' => 'Memperbarui foto profil',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Foto profil berhasil diupdate',
                'photo_url' => asset('storage/' . $path)
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the user's password.
     */
    public function updatePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => ['required', 'string'],
            'new_password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi',
            'new_password.required' => 'Password baru wajib diisi',
            'new_password.confirmed' => 'Konfirmasi password tidak cocok',
            'new_password.min' => 'Password minimal 8 karakter',
        ]);
        
        if ($validator->fails()) {
            return redirect()->route('profile')
                ->withErrors($validator, 'password')
                ->withInput()
                ->with('error', 'Gagal mengubah password');
        }
        
        $user = Auth::user();
        
        // Check current password
        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()->route('profile')
                ->with('error', 'Password saat ini salah');
        }
        
        // Check if new password is same as current
        if (Hash::check($request->new_password, $user->password)) {
            return redirect()->route('profile')
                ->with('error', 'Password baru tidak boleh sama dengan password saat ini');
        }
        
        try {
            DB::beginTransaction();
            
            // Update password
            $user->password = Hash::make($request->new_password);
            $user->save();
            
            // Log the activity
            LogActivity::create([
                'user_id' => $user->id,
                'action' => 'password_change',
                'model_type' => User::class,
                'model_id' => $user->id,
                'keterangan' => 'Mengubah password akun',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            
            DB::commit();
            
            return redirect()->route('profile')
                ->with('success', 'Password berhasil diubah!')
                ->with('tab', 'security');
                
        } catch (\Exception $e) {
            DB::rollBack();
            
            return redirect()->route('profile')
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage())
                ->with('tab', 'security');
        }
    }

    /**
     * Request account verification.
     */
    public function requestVerification(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'verification_docs' => ['required', 'array', 'min:1'],
            'verification_docs.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'verification_docs.required' => 'Dokumen verifikasi wajib diupload',
            'verification_docs.min' => 'Minimal upload 1 dokumen',
            'verification_docs.*.mimes' => 'Format dokumen harus pdf, jpg, jpeg, atau png',
            'verification_docs.*.max' => 'Ukuran dokumen maksimal 5MB',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $user = Auth::user();
        
        // Check if already verified or pending
        if ($user->status_verifikasi == 'terverifikasi') {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda sudah terverifikasi'
            ], 400);
        }
        
        if ($user->status_verifikasi == 'proses') {
            return response()->json([
                'success' => false,
                'message' => 'Verifikasi akun Anda sedang diproses'
            ], 400);
        }
        
        try {
            DB::beginTransaction();
            
            // Store verification documents
            $documents = [];
            foreach ($request->file('verification_docs') as $file) {
                $path = $file->store('verification-docs/' . $user->id, 'public');
                $documents[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                ];
            }
            
            // Update user verification status
            $user->status_verifikasi = 'proses';
            $user->verification_documents = json_encode($documents);
            $user->verification_requested_at = now();
            $user->save();
            
            // Log the activity
            LogActivity::create([
                'user_id' => $user->id,
                'action' => 'verification_request',
                'model_type' => User::class,
                'model_id' => $user->id,
                'keterangan' => 'Mengajukan verifikasi akun',
                'data' => json_encode(['document_count' => count($documents)]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Permintaan verifikasi berhasil dikirim. Admin akan memproses dalam 1-3 hari kerja.'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update notification settings.
     */
    public function updateNotifications(Request $request)
    {
        $user = Auth::user();
        
        $validator = Validator::make($request->all(), [
            'email_notifications' => ['boolean'],
            'push_notifications' => ['boolean'],
            'status_updates' => ['boolean'],
            'newsletters' => ['boolean'],
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        try {
            $currentSettings = json_decode($user->notification_settings ?? '{}', true);
            $newSettings = array_merge($currentSettings, $request->only([
                'email_notifications',
                'push_notifications',
                'status_updates',
                'newsletters'
            ]));
            
            $user->notification_settings = json_encode($newSettings);
            $user->save();
            
            // Log the activity
            LogActivity::create([
                'user_id' => $user->id,
                'action' => 'notification_settings_update',
                'model_type' => User::class,
                'model_id' => $user->id,
                'keterangan' => 'Memperbarui pengaturan notifikasi',
                'data' => json_encode($newSettings),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Pengaturan notifikasi berhasil diperbarui'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update user preferences.
     */
    public function updatePreferences(Request $request)
    {
        $user = Auth::user();
        
        $validator = Validator::make($request->all(), [
            'language' => ['string', 'in:id,en'],
            'theme' => ['string', 'in:light,dark,auto'],
            'timezone' => ['string', 'in:WIB,WITA,WIT'],
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        try {
            $currentPreferences = json_decode($user->preferences ?? '{}', true);
            $newPreferences = array_merge($currentPreferences, $request->only([
                'language',
                'theme',
                'timezone'
            ]));
            
            $user->preferences = json_encode($newPreferences);
            $user->save();
            
            // Log the activity
            LogActivity::create([
                'user_id' => $user->id,
                'action' => 'preferences_update',
                'model_type' => User::class,
                'model_id' => $user->id,
                'keterangan' => 'Memperbarui preferensi pengguna',
                'data' => json_encode($newPreferences),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Preferensi berhasil diperbarui'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export user data.
     */
    public function exportData()
    {
        $user = Auth::user();
        
        try {
            // Get all user data
            $data = [
                'user_info' => [
                    'id' => $user->id,
                    'nama' => $user->nama,
                    'nik' => $user->nik,
                    'email' => $user->email,
                    'tanggal_lahir' => $user->tanggal_lahir,
                    'tempat_lahir' => $user->tempat_lahir,
                    'jenis_kelamin' => $user->jenis_kelamin,
                    'agama' => $user->agama,
                    'status_pernikahan' => $user->status_pernikahan,
                    'pekerjaan' => $user->pekerjaan,
                    'alamat' => $user->alamat,
                    'no_telepon' => $user->no_telepon,
                    'golongan_darah' => $user->golongan_darah,
                    'pendidikan_terakhir' => $user->pendidikan_terakhir,
                    'status_verifikasi' => $user->status_verifikasi,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ],
                'surat_data' => $user->surat()->get()->map(function($surat) {
                    return [
                        'id' => $surat->id,
                        'jenis_surat' => $surat->jenis_surat,
                        'nomor_surat' => $surat->nomor_surat,
                        'keterangan' => $surat->keterangan,
                        'status' => $surat->status,
                        'tanggal_pengajuan' => $surat->tanggal_pengajuan,
                        'tanggal_selesai' => $surat->tanggal_selesai,
                        'catatan_admin' => $surat->catatan_admin,
                        'created_at' => $surat->created_at,
                        'updated_at' => $surat->updated_at,
                    ];
                }),
                'activity_log' => $user->activities()->get()->map(function($activity) {
                    return [
                        'id' => $activity->id,
                        'action' => $activity->action,
                        'keterangan' => $activity->keterangan,
                        'data' => $activity->data,
                        'created_at' => $activity->created_at,
                    ];
                }),
                'export_metadata' => [
                    'exported_at' => now()->toDateTimeString(),
                    'export_format' => 'JSON',
                    'data_version' => '1.0',
                ]
            ];
            
            // Create filename
            $filename = 'user-data-' . $user->id . '-' . now()->format('Y-m-d-H-i-s') . '.json';
            
            // Store the file temporarily
            $filePath = storage_path('app/temp/' . $filename);
            file_put_contents($filePath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            
            // Log the activity
            LogActivity::create([
                'user_id' => $user->id,
                'action' => 'data_export',
                'model_type' => User::class,
                'model_id' => $user->id,
                'keterangan' => 'Mengekspor data pribadi',
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
            
            // Return download response
            return response()->download($filePath, $filename, [
                'Content-Type' => 'application/json',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ])->deleteFileAfterSend(true);
            
        } catch (\Exception $e) {
            return redirect()->route('profile')
                ->with('error', 'Gagal mengekspor data: ' . $e->getMessage())
                ->with('tab', 'settings');
        }
    }

    /**
     * Request account deactivation.
     */
    public function requestDeactivation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => 'Alasan deaktivasi wajib diisi',
            'reason.max' => 'Alasan maksimal 500 karakter',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $user = Auth::user();
        
        // Check if already deactivated
        if ($user->status_kependudukan == 'nonaktif') {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda sudah dinonaktifkan'
            ], 400);
        }
        
        try {
            DB::beginTransaction();
            
            // Create deactivation request
            $user->deactivation_request = json_encode([
                'reason' => $request->reason,
                'requested_at' => now()->toDateTimeString(),
                'status' => 'pending',
            ]);
            $user->save();
            
            // Log the activity
            LogActivity::create([
                'user_id' => $user->id,
                'action' => 'deactivation_request',
                'model_type' => User::class,
                'model_id' => $user->id,
                'keterangan' => 'Mengajukan deaktivasi akun',
                'data' => json_encode(['reason' => $request->reason]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Permintaan deaktivasi berhasil dikirim. Admin akan memproses permintaan Anda.'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Request account deletion.
     */
    public function requestDeletion(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'confirmation' => ['required', 'string', 'in:HAPUS'],
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'confirmation.required' => 'Konfirmasi wajib diisi',
            'confirmation.in' => 'Harap ketik "HAPUS" dengan huruf kapital untuk konfirmasi',
            'reason.required' => 'Alasan penghapusan wajib diisi',
            'reason.max' => 'Alasan maksimal 500 karakter',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $user = Auth::user();
        
        try {
            DB::beginTransaction();
            
            // Create deletion request
            $user->deletion_request = json_encode([
                'reason' => $request->reason,
                'confirmation' => $request->confirmation,
                'requested_at' => now()->toDateTimeString(),
                'status' => 'pending',
            ]);
            $user->save();
            
            // Log the activity
            LogActivity::create([
                'user_id' => $user->id,
                'action' => 'deletion_request',
                'model_type' => User::class,
                'model_id' => $user->id,
                'keterangan' => 'Mengajukan penghapusan akun permanen',
                'data' => json_encode(['reason' => $request->reason]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Permintaan penghapusan akun berhasil dikirim. Admin akan menghubungi Anda untuk konfirmasi lebih lanjut.'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's activity log.
     */
    public function getActivities(Request $request)
    {
        $user = Auth::user();
        
        $query = LogActivity::where('user_id', $user->id)
            ->orderBy('created_at', 'desc');
        
        // Apply filters
        if ($request->has('type') && $request->type != 'all') {
            $query->where('action', $request->type);
        }
        
        if ($request->has('date_range')) {
            switch ($request->date_range) {
                case 'today':
                    $query->whereDate('created_at', today());
                    break;
                case 'week':
                    $query->whereBetween('created_at', [
                        now()->startOfWeek(),
                        now()->endOfWeek()
                    ]);
                    break;
                case 'month':
                    $query->whereMonth('created_at', now()->month)
                        ->whereYear('created_at', now()->year);
                    break;
                case 'year':
                    $query->whereYear('created_at', now()->year);
                    break;
            }
        }
        
        $activities = $query->paginate(15);
        
        $html = '';
        foreach ($activities as $activity) {
            $html .= view('profile.partials.activity-item', compact('activity'))->render();
        }
        
        if ($activities->isEmpty()) {
            $html = '<div class="empty-state">
                        <i class="fas fa-history"></i>
                        <p>Belum ada aktivitas</p>
                    </div>';
        }
        
        return response()->json([
            'success' => true,
            'activities' => $activities,
            'html' => $html,
            'pagination' => (string) $activities->links()
        ]);
    }

    /**
     * Terminate specific session.
     */
    public function terminateSession(Request $request, $sessionId)
    {
        $user = Auth::user();
        
        try {
            DB::table('sessions')
                ->where('id', $sessionId)
                ->where('user_id', $user->id)
                ->delete();
            
            // Log the activity
            LogActivity::create([
                'user_id' => $user->id,
                'action' => 'session_terminate',
                'keterangan' => 'Mengakhiri sesi login',
                'data' => json_encode(['session_id' => $sessionId]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Sesi berhasil diakhiri'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Terminate all other sessions.
     */
    public function terminateOtherSessions(Request $request)
    {
        $user = Auth::user();
        $currentSessionId = session()->getId();
        
        try {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
            
            // Log the activity
            LogActivity::create([
                'user_id' => $user->id,
                'action' => 'sessions_terminate_all',
                'keterangan' => 'Mengakhiri semua sesi login lainnya',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Semua sesi lain berhasil diakhiri'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user statistics for dashboard.
     */
    public function getStatistics()
    {
        $user = Auth::user();
        
        $totalSurat = Surat::where('user_id', $user->id)->count();
        $suratProses = Surat::where('user_id', $user->id)
            ->where('status', 'proses')
            ->count();
        $suratSelesai = Surat::where('user_id', $user->id)
            ->where('status', 'selesai')
            ->count();
        $suratDitolak = Surat::where('user_id', $user->id)
            ->where('status', 'ditolak')
            ->count();
        
        return response()->json([
            'success' => true,
            'statistics' => [
                'totalSurat' => $totalSurat,
                'suratProses' => $suratProses,
                'suratSelesai' => $suratSelesai,
                'suratDitolak' => $suratDitolak,
            ]
        ]);
    }

    /**
     * Check verification status.
     */
    public function checkVerificationStatus()
    {
        $user = Auth::user();
        
        return response()->json([
            'success' => true,
            'status' => $user->status_verifikasi,
            'message' => $this->getVerificationMessage($user->status_verifikasi)
        ]);
    }
    
    /**
     * Get verification status message.
     */
    private function getVerificationMessage($status)
    {
        switch ($status) {
            case 'terverifikasi':
                return 'Akun Anda sudah terverifikasi';
            case 'proses':
                return 'Verifikasi akun sedang diproses';
            default:
                return 'Akun Anda belum terverifikasi';
        }
    }

    /**
     * Update user's contact information.
     */
    public function updateContactInfo(Request $request)
    {
        $user = Auth::user();
        
        $validator = Validator::make($request->all(), [
            'no_telepon' => ['required', 'string', 'max:15'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        try {
            $oldEmail = $user->email;
            $oldPhone = $user->no_telepon;
            
            $user->update($request->only(['no_telepon', 'email']));
            
            // Log the activity
            LogActivity::create([
                'user_id' => $user->id,
                'action' => 'contact_update',
                'model_type' => User::class,
                'model_id' => $user->id,
                'keterangan' => 'Memperbarui informasi kontak',
                'old_data' => json_encode(['email' => $oldEmail, 'no_telepon' => $oldPhone]),
                'new_data' => json_encode(['email' => $user->email, 'no_telepon' => $user->no_telepon]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Informasi kontak berhasil diperbarui'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Send verification email.
     */
    public function sendVerificationEmail(Request $request)
    {
        $user = Auth::user();
        
        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'success' => false,
                'message' => 'Email sudah terverifikasi'
            ], 400);
        }
        
        try {
            // In Laravel 12, you would typically use:
            // $user->sendEmailVerificationNotification();
            
            // For this example, we'll simulate sending
            LogActivity::create([
                'user_id' => $user->id,
                'action' => 'verification_email_sent',
                'model_type' => User::class,
                'model_id' => $user->id,
                'keterangan' => 'Mengirim email verifikasi',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Email verifikasi berhasil dikirim'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download user documents.
     */
    public function downloadDocument($type)
    {
        $user = Auth::user();
        
        // Define valid document types
        $documentTypes = [
            'profile' => 'Data Profil',
            'surat' => 'Riwayat Surat',
            'activity' => 'Log Aktivitas',
        ];
        
        if (!array_key_exists($type, $documentTypes)) {
            return response()->json([
                'success' => false,
                'message' => 'Tipe dokumen tidak valid'
            ], 400);
        }
        
        try {
            // Generate document content
            $content = $this->generateDocumentContent($user, $type);
            $filename = strtolower(str_replace(' ', '-', $documentTypes[$type])) . '-' . $user->id . '-' . now()->format('Y-m-d') . '.txt';
            
            // Log the activity
            LogActivity::create([
                'user_id' => $user->id,
                'action' => 'document_download',
                'keterangan' => 'Mengunduh dokumen ' . $documentTypes[$type],
                'data' => json_encode(['type' => $type]),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
            
            return response($content)
                ->header('Content-Type', 'text/plain')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat dokumen: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Generate document content.
     */
    private function generateDocumentContent($user, $type)
    {
        $content = "========================================\n";
        $content .= "          DESA RAMBATAN WETAN           \n";
        $content .= "      LAYANAN ADMINISTRASI DIGITAL      \n";
        $content .= "========================================\n\n";
        
        $content .= "DOkumen: " . strtoupper($type) . " - " . $user->nama . "\n";
        $content .= "Tanggal Generate: " . now()->format('d/m/Y H:i:s') . "\n";
        $content .= "ID Pengguna: " . $user->id . "\n";
        $content .= "NIK: " . $user->nik . "\n";
        $content .= "========================================\n\n";
        
        switch ($type) {
            case 'profile':
                $content .= "DATA PROFIL LENGKAP\n";
                $content .= "===================\n\n";
                $content .= "Nama Lengkap: " . $user->nama . "\n";
                $content .= "Email: " . $user->email . "\n";
                $content .= "Telepon: " . $user->no_telepon . "\n";
                $content .= "Alamat: " . $user->alamat . "\n";
                $content .= "TTL: " . ($user->tempat_lahir ?? '-') . ", " . date('d/m/Y', strtotime($user->tanggal_lahir)) . "\n";
                $content .= "Jenis Kelamin: " . ($user->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan') . "\n";
                $content .= "Agama: " . ($user->agama ?? '-') . "\n";
                $content .= "Status Pernikahan: " . ($user->status_pernikahan ?? '-') . "\n";
                $content .= "Pekerjaan: " . ($user->pekerjaan ?? '-') . "\n";
                $content .= "Pendidikan Terakhir: " . ($user->pendidikan_terakhir ?? '-') . "\n";
                $content .= "Golongan Darah: " . ($user->golongan_darah ?? '-') . "\n";
                $content .= "Status Verifikasi: " . $user->status_verifikasi . "\n";
                $content .= "Tanggal Bergabung: " . $user->created_at->format('d/m/Y H:i:s') . "\n";
                break;
                
            case 'surat':
                $surat = $user->surat()->orderBy('created_at', 'desc')->get();
                $content .= "RIWAYAT PENGAJUAN SURAT\n";
                $content .= "=======================\n\n";
                $content .= "Total Surat: " . $surat->count() . "\n\n";
                
                foreach ($surat as $index => $item) {
                    $content .= ($index + 1) . ". " . $this->getJenisSuratName($item->jenis_surat) . "\n";
                    $content .= "    No. Surat: " . ($item->nomor_surat ?? 'Belum ada') . "\n";
                    $content .= "    Status: " . strtoupper($item->status) . "\n";
                    $content .= "    Tanggal Pengajuan: " . $item->tanggal_pengajuan->format('d/m/Y H:i') . "\n";
                    if ($item->tanggal_selesai) {
                        $content .= "    Tanggal Selesai: " . $item->tanggal_selesai->format('d/m/Y H:i') . "\n";
                    }
                    $content .= "    Keterangan: " . substr($item->keterangan, 0, 100) . "...\n";
                    $content .= "\n";
                }
                break;
                
            case 'activity':
                $activities = LogActivity::where('user_id', $user->id)
                    ->orderBy('created_at', 'desc')
                    ->take(100)
                    ->get();
                $content .= "LOG AKTIVITAS\n";
                $content .= "=============\n\n";
                $content .= "Total Aktivitas: " . $activities->count() . "\n\n";
                
                foreach ($activities as $index => $activity) {
                    $content .= ($index + 1) . ". [" . $activity->created_at->format('d/m/Y H:i') . "] " . $activity->keterangan . "\n";
                }
                break;
        }
        
        $content .= "\n========================================\n";
        $content .= "Dokumen ini dibuat secara otomatis oleh\n";
        $content .= "Sistem Administrasi Desa Rambatan Wetan\n";
        $content .= "========================================\n";
        
        return $content;
    }
    
    /**
     * Get jenis surat name.
     */
    private function getJenisSuratName($type)
    {
        $types = [
            'surat_izin_usaha' => 'Surat Izin Usaha',
            'surat_tidak_mampu' => 'Surat Keterangan Tidak Mampu',
            'surat_domisili' => 'Surat Keterangan Domisili',
        ];
        
        return $types[$type] ?? $type;
    }

    /**
     * Parse user agent string.
     */
    private function parseUserAgent($userAgent)
    {
        $result = [
            'browser' => 'Unknown',
            'platform' => 'Unknown',
            'device' => 'Desktop',
        ];
        
        if (!$userAgent) {
            return $result;
        }
        
        // Simple parsing for common browsers
        if (strpos($userAgent, 'Chrome') !== false) {
            $result['browser'] = 'Chrome';
        } elseif (strpos($userAgent, 'Firefox') !== false) {
            $result['browser'] = 'Firefox';
        } elseif (strpos($userAgent, 'Safari') !== false) {
            $result['browser'] = 'Safari';
        } elseif (strpos($userAgent, 'Edge') !== false) {
            $result['browser'] = 'Edge';
        }
        
        // Parse platform
        if (strpos($userAgent, 'Windows') !== false) {
            $result['platform'] = 'Windows';
        } elseif (strpos($userAgent, 'Mac') !== false) {
            $result['platform'] = 'Mac';
        } elseif (strpos($userAgent, 'Linux') !== false) {
            $result['platform'] = 'Linux';
        } elseif (strpos($userAgent, 'Android') !== false) {
            $result['platform'] = 'Android';
            $result['device'] = 'Mobile';
        } elseif (strpos($userAgent, 'iPhone') !== false || strpos($userAgent, 'iPad') !== false) {
            $result['platform'] = 'iOS';
            $result['device'] = strpos($userAgent, 'iPad') !== false ? 'Tablet' : 'Mobile';
        }
        
        return $result;
    }
}