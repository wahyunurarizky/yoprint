<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>File Upload</title>

    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
    <script>
        // Setel PUSHER_APP_KEY sebelum Echo di-load
        // Kita gunakan driver 'pusher' tapi arahkan ke server Reverb kita
        window.Pusher.logToConsole = true; // Opsional, untuk debugging

        window.Echo = new Echo({
            broadcaster: 'reverb',
            key: '{{ config('broadcasting.connections.reverb.key') }}', // Ambil dari config
            wsHost: window.location.hostname,
            wsPort: {{ config('broadcasting.connections.reverb.port', 8080) }},
            wssPort: {{ config('broadcasting.connections.reverb.port', 8080) }},
            forceTLS: false,
            enabledTransports: ['ws', 'wss'],
            cluster: 'mt1', // Wajib diisi, tapi tidak digunakan oleh Reverb
        });
    </script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .upload-area {
            border: 2px solid #333;
            padding: 30px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #fff;
            transition: background-color 0.3s;
        }

        .upload-area.dragover {
            background-color: #f0f0f0;
        }

        .upload-text {
            font-size: 18px;
            color: #666;
        }

        .upload-btn {
            background-color: #fff;
            border: 2px solid #333;
            padding: 12px 30px;
            font-size: 16px;
            cursor: pointer;
            border-radius: 4px;
            transition: all 0.3s;
        }

        .upload-btn:hover {
            background-color: #333;
            color: white;
        }

        .upload-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        input[type="file"] {
            display: none;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid #333;
        }

        th,
        td {
            padding: 15px;
            text-align: left;
            border: 1px solid #333;
        }

        th {
            background-color: #e0e0e0;
            font-weight: bold;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        tr:hover {
            background-color: #f0f0f0;
        }

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 14px;
        }

        .status-pending {
            background-color: #ffeaa7;
            color: #2d3436;
        }

        .status-processing {
            background-color: #74b9ff;
            color: #2d3436;
        }

        .status-failed {
            background-color: #ff7675;
            color: white;
        }

        .status-completed {
            background-color: #55efc4;
            color: #2d3436;
        }

        .loading {
            text-align: center;
            padding: 20px;
            color: #666;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        .alert-error {
            background-color: #ff7675;
            color: white;
        }

        .alert-success {
            background-color: #55efc4;
            color: #2d3436;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }
    </style>
</head>

<body>
    <div class="container" x-data="fileUpload()" x-init="loadFiles()">

        <!-- Alert Messages -->
        <div x-show="error" x-text="error" class="alert alert-error" x-transition></div>
        <div x-show="success" x-text="success" class="alert alert-success" x-transition></div>

        <!-- Upload Area -->
        <div class="upload-area" @dragover.prevent="dragover = true" @dragleave.prevent="dragover = false"
            @drop.prevent="handleDrop($event)" :class="{ 'dragover': dragover }">
            <span class="upload-text">Select file/Drag and drop</span>
            <button class="upload-btn" @click="$refs.fileInput.click()" :disabled="uploading">
                <span x-text="uploading ? 'Uploading...' : 'Upload File'"></span>
            </button>
            <input type="file" x-ref="fileInput" @change="uploadFile($event)">
        </div>

        <!-- Files Table -->
        <table>
            <thead>
                <tr>
                    <th>Time</th>
                    <th>File Name</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <template x-if="loading">
                    <tr>
                        <td colspan="3" class="loading">Loading...</td>
                    </tr>
                </template>

                <template x-if="!loading && files.length === 0">
                    <tr>
                        <td colspan="3" class="empty-state">No files uploaded yet</td>
                    </tr>
                </template>

                <template x-for="file in files" :key="file.id">
                    <tr>
                        <td>
                            <span x-text="file.time"></span><br>
                            <small style="color: #999;" x-text="'(' + file.time_relative + ')'"></small>
                        </td>
                        <td x-text="file.file_name"></td>
                        <td>
                            <span class="status" :class="'status-' + file.status" x-text="file.status"></span>
                            {{-- if error show error_message --}}
                            <template x-if="file.status === 'failed' && file.error_message">
                                <div style="color: red; margin-top: 5px;" x-text="file.error_message"></div>
                            </template>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Axios -->
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>

    <script>
        // Setup Axios defaults
        axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
        axios.defaults.headers.common['Accept'] = 'application/json';

        function fileUpload() {
            return {
                files: [],
                loading: true,
                uploading: false,
                dragover: false,
                error: '',
                success: '',

                // init akan dipanggil oleh x-init
                init() {
                    this.loadFiles();

                    if (window.Echo) {
                        this.listenForUpdates();
                    }
                },

                listenForUpdates() {
                    // Ganti Echo.private() menjadi Echo.channel()
                    console.log(window.Echo)
                    window.Echo.channel('file-uploads-status')
                        .listen('FileUploadStatusUpdated', (e) => {
                            console.log('Reverb public event received:', e);

                            // Cari file di array
                            const index = this.files.findIndex(f => f.id === e.id);

                            if (index !== -1) {
                                // Update statusnya secara reaktif
                                this.files[index].status = e.status;

                                if (e.status === 'failed') {
                                    console.error('File processing failed:', e.error_message);
                                }
                            } else {
                                // Jika file baru belum ada di list (ini terjadi setelah upload baru)
                                // Anda bisa memuat ulang seluruh list
                                this.loadFiles();
                            }
                        });
                },

                // Load files dari API
                async loadFiles() {
                    this.loading = true;
                    try {
                        const response = await axios.get('/api/file-uploads');
                        this.files = response.data.data;
                    } catch (err) {
                        this.showError('Failed to load files');
                        console.error(err);
                    } finally {
                        this.loading = false;
                    }
                },

                // Upload file
                async uploadFile(event) {
                    const file = event.target.files[0];
                    if (!file) return;

                    await this.handleUpload(file);
                    event.target.value = ''; // Reset input
                },

                // Handle drop
                async handleDrop(event) {
                    this.dragover = false;
                    const file = event.dataTransfer.files[0];
                    if (file) {
                        await this.handleUpload(file);
                    }
                },

                // Handle upload process
                async handleUpload(file) {
                    this.uploading = true;
                    this.hideMessages();

                    const formData = new FormData();
                    formData.append('file', file);

                    try {
                        await axios.post('/api/file-uploads', formData, {
                            headers: {
                                'Content-Type': 'multipart/form-data'
                            }
                        });
                        this.showSuccess('File uploaded successfully!');
                        await this.loadFiles(); // Refresh table
                    } catch (err) {
                        console.log(err, 'asd')
                        this.showError(err.response?.data?.message || err.message);
                        console.error(err);
                    } finally {
                        this.uploading = false;
                    }
                },

                // Show messages
                showError(message) {
                    this.error = message;
                    setTimeout(() => this.error = '', 5000);
                },

                showSuccess(message) {
                    this.success = message;
                    setTimeout(() => this.success = '', 5000);
                },

                hideMessages() {
                    this.error = '';
                    this.success = '';
                }
            }
        }
    </script>
</body>

</html>
