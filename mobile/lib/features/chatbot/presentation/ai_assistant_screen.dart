import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import '../../../core/auth/auth_service.dart';
import '../../../core/network/api_client.dart';
import '../../../shared/theme/app_colors.dart';
import '../../../shared/widgets/formatted_markdown_text.dart';
import '../../../shared/widgets/siappik_motion_widgets.dart';
import '../../../shared/widgets/v2_components.dart';
import '../../../shared/widgets/v2_toast.dart';

class ChatMessageModel {
  final String text;
  final bool isUser;
  final DateTime time;

  ChatMessageModel({
    required this.text,
    required this.isUser,
    required this.time,
  });
}

class _QuickTopicCardData {
  final IconData icon;
  final String title;
  final String subtitle;
  final String prompt;
  final Color accent;
  final Color tint;

  const _QuickTopicCardData({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.prompt,
    required this.accent,
    required this.tint,
  });
}

class AIAssistantScreen extends StatefulWidget {
  final bool isKeyboardOpen;

  const AIAssistantScreen({super.key, this.isKeyboardOpen = false});

  @override
  State<AIAssistantScreen> createState() => _AIAssistantScreenState();
}

class _AIAssistantScreenState extends State<AIAssistantScreen>
    with SingleTickerProviderStateMixin {
  final ApiClient _apiClient = ApiClient();
  final AuthService _authService = AuthService();
  final TextEditingController _messageController = TextEditingController();
  final ScrollController _scrollController = ScrollController();

  late final AnimationController _typingDotsCtrl;

  final List<ChatMessageModel> _messages = [];
  String? _sessionId;
  bool _isLoading = false;
  bool _isPetugas = false;
  String _userName = '';
  String _fieldRoleLabel = 'Personil Lapangan';
  bool _hasInput = false;

  @override
  void initState() {
    super.initState();
    _typingDotsCtrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1100),
    );
    _messageController.addListener(() {
      final nonEmpty = _messageController.text.trim().isNotEmpty;
      if (nonEmpty != _hasInput && mounted) {
        setState(() => _hasInput = nonEmpty);
      }
    });
    _checkRoleAndInit();
  }

  Future<void> _checkRoleAndInit() async {
    final user = await _authService.getCurrentUser();
    if (mounted) {
      setState(() {
        _isPetugas = user?.isFieldUser == true;
        _userName = (user?.name ?? '').trim();
        if (user != null && user.isFieldUser) {
          _fieldRoleLabel = user.fieldRoleLabel;
        }
      });
    }
    await _initChatSession();
  }

  @override
  void dispose() {
    _typingDotsCtrl.dispose();
    _messageController.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  Future<void> _initChatSession() async {
    try {
      final res = await _apiClient.dio.post('/chat/sessions', data: {
        'role': _isPetugas ? 'PETUGAS' : 'WARGA',
      });
      if (res.statusCode == 201 && res.data['data'] != null && mounted) {
        setState(() {
          _sessionId = res.data['data']['session_id'].toString();
        });
      }
    } catch (_) {}
  }

  Future<void> _resetConversation() async {
    setState(() {
      _messages.clear();
      _sessionId = null;
      _isLoading = false;
    });
    await _initChatSession();
    if (mounted) {
      showV2Toast(
        context,
        message: 'Percakapan baru dimulai',
        type: V2ToastType.info,
        duration: const Duration(seconds: 2),
      );
    }
  }

  Future<void> _sendMessage([String? presetText]) async {
    final text = (presetText ?? _messageController.text).trim();
    if (text.isEmpty || _isLoading) return;

    if (presetText == null) {
      _messageController.clear();
    }

    setState(() {
      _messages.add(
        ChatMessageModel(text: text, isUser: true, time: DateTime.now()),
      );
      _isLoading = true;
    });
    _typingDotsCtrl.repeat();

    _scrollToBottom();

    try {
      if (_sessionId == null) {
        await _initChatSession();
      }
      if (_sessionId != null) {
        final res = await _apiClient.dio.post(
          '/chat/sessions/$_sessionId/messages',
          data: {
            'message': text,
            'role': _isPetugas ? 'PETUGAS' : 'WARGA',
          },
        );

        if (res.statusCode == 200 && res.data['data'] != null) {
          final reply = res.data['data']['reply'] ?? 'Terima kasih atas informasi Anda.';
          if (mounted) {
            setState(() {
              _messages.add(
                ChatMessageModel(text: reply, isUser: false, time: DateTime.now()),
              );
            });
          }
          return;
        }
      }

      await Future.delayed(const Duration(milliseconds: 450));
      final reply = _getSmartOfflineResponse(text);
      if (mounted) {
        setState(() {
          _messages.add(
            ChatMessageModel(text: reply, isUser: false, time: DateTime.now()),
          );
        });
      }
    } catch (_) {
      final reply = _getSmartOfflineResponse(text);
      if (mounted) {
        setState(() {
          _messages.add(
            ChatMessageModel(text: reply, isUser: false, time: DateTime.now()),
          );
        });
      }
    } finally {
      _typingDotsCtrl.stop();
      if (mounted) {
        setState(() => _isLoading = false);
        _scrollToBottom();
      }
    }
  }

  String _getSmartOfflineResponse(String input) {
    final lower = input.toLowerCase();

    if (_isPetugas) {
      if (lower.contains('apa itu petugas') ||
          lower.contains('personil lapangan') ||
          lower.contains('pengawas lapangan') ||
          lower.contains('peran petugas') ||
          lower.contains('tugas petugas') ||
          lower.contains('siapa petugas')) {
        return '**Mengenal Peran $_fieldRoleLabel (Dinas PUPR):**\n\n'
            'Tim teknis operasional resmi yang bertugas langsung di lokasi untuk menangani perbaikan infrastruktur berdasarkan penugasan Operator Dinas.\n\n'
            '**Wewenang & Alur Kerja:**\n'
            '1. **Menerima Tugas:** Memantau daftar penugasan lengkap dengan titik GPS dan foto kondisi awal.\n'
            '2. **Navigasi Peta:** Melihat rute tercepat menuju lokasi kerusakan.\n'
            '3. **Mulai Pekerjaan:** Menandai dimulainya pekerjaan agar progres warga terpantau.\n'
            '4. **Kirim Bukti Selesai:** Mengunggah foto hasil perbaikan beserta catatan singkat.\n\n'
            '**Ketentuan Penting:**\n'
            '• Maksimal **3 tugas aktif** per regu secara bersamaan.\n'
            '• Hanya regu yang ditugaskan resmi yang dapat memulai kerja dan mengirim bukti.';
      }

      if (lower.contains('otp') || lower.contains('kode otp') || lower.contains('verifikasi otp')) {
        return '**Panduan Kode OTP:**\n\n'
            'Kode OTP adalah 6 digit kode keamanan yang dikirim ke email akun Anda saat mengatur ulang kata sandi.\n\n'
            '1. Pada halaman masuk, ketuk **"Lupa kata sandi?"**.\n'
            '2. Masukkan alamat email akun Anda.\n'
            '3. Salin 6 digit kode OTP dari kotak masuk email (atau folder Spam).\n'
            '4. Masukkan OTP lalu buat kata sandi baru.';
      }

      if (lower.contains('password') || lower.contains('sandi') || lower.contains('reset')) {
        return '**Cara Mengubah Kata Sandi:**\n\n'
            '1. **Saat Sudah Masuk:** Buka tab **Profil** -> pilih **Ubah Kata Sandi** -> masukkan sandi saat ini dan sandi baru (minimal 8 karakter, ada huruf besar & angka).\n'
            '2. **Jika Lupa Sandi:** Ketuk **"Lupa kata sandi?"** di halaman masuk lalu ikuti verifikasi OTP email.';
      }

      if (lower.contains('ambil') || lower.contains('tugas baru') || lower.contains('mulai kerja')) {
        return '**Langkah Memulai Tugas Lapangan:**\n\n'
            '1. Buka tab **Tugas** untuk melihat aduan yang ditugaskan ke regu Anda.\n'
            '2. Ketuk kartu tugas untuk memeriksa foto awal dan lokasi di peta.\n'
            '3. Tekan **"Mulai Kerja Lapangan"** setibanya di lokasi.\n'
            '4. Setiap regu dapat menangani maksimal **3 tugas aktif** sekaligus.';
      }

      if (lower.contains('foto') || lower.contains('validasi') || lower.contains('bukti') || lower.contains('kamera')) {
        return '**Tips Foto Bukti Validasi Lapangan:**\n\n'
            '1. Pastikan permukaan perbaikan tampak jelas, rata, dan terang.\n'
            '2. Hindari foto buram atau terlalu gelap.\n'
            '3. Untuk kerusakan **Titik**, ambil foto langsung di lokasi dalam **radius 50 meter** dari titik aduan.\n'
            '4. Tulis catatan singkat tentang pekerjaan atau material yang dipakai.';
      }

      if (lower.contains('3') || lower.contains('maksimal') || lower.contains('batas tugas') || lower.contains('kuota')) {
        return '**Aturan Kuota 3 Tugas & Standar SLA:**\n\n'
            '• Setiap regu dibatasi maksimal **3 tugas aktif** secara bersamaan agar kualitas perbaikan terjaga.\n'
            '• Selesaikan dan kirim bukti minimal 1 tugas sebelum mengambil tugas berikutnya.\n\n'
            '**Target Waktu (SLA):**\n'
            '• Jalan berlubang / aspal: **48 Jam**\n'
            '• Jembatan darurat: **24 Jam**\n'
            '• Fasilitas umum lainnya: **72 Jam**';
      }

      if (lower.contains('sop') || lower.contains('tambal') || lower.contains('lubang') || lower.contains('aspal')) {
        return '**SOP Penambalan Jalan Berlubang (PUPR):**\n\n'
            '1. Pasang rambu pengaman (traffic cone) minimal 25m sebelum area kerja.\n'
            '2. Tandai dan potong tepi lubang secara rapi.\n'
            '3. Bersihkan debu, kerikil lepas, dan genangan air.\n'
            '4. Semprotkan tack coat secara merata.\n'
            '5. Hampar Hotmix AC-WC (tebal padat minimal 4 cm) dan padatkan rata.\n'
            '6. Ambil foto hasil akhir lalu tekan **"Kirim Bukti"**.';
      }

      if (lower.contains('sla') || lower.contains('waktu') || lower.contains('tenggat')) {
        return '**Standar Waktu Kerja Lapangan (SLA):**\n\n'
            '• **Jalan Berlubang / Aspal:** Maksimal **48 Jam**\n'
            '• **Jembatan Darurat / Kritis:** Maksimal **24 Jam**\n'
            '• **Fasilitas Umum Lainnya:** Maksimal **72 Jam**';
      }
    }

    if (lower.contains('cara') && (lower.contains('lapor') || lower.contains('buat'))) {
      return '**Cara Mudah Membuat Laporan:**\n\n'
          '1. Ketuk tombol biru **+ Lapor** di bagian tengah bawah layar.\n'
          '2. **Ambil foto** langsung ke arah jalan atau fasilitas yang rusak.\n'
          '3. Pilih tipe laporan (**Titik** untuk kerusakan lokal, atau **Ruas** jika memanjang ≥ 500 meter).\n'
          '4. Ceritakan kondisi kerusakan dan pastikan titik lokasi di peta sudah sesuai.\n'
          '5. Tekan **Kirim Laporan Sekarang** — Anda langsung mendapat nomor tiket untuk memantau progres.';
    }

    if (lower.contains('tentang aplikasi') || lower.contains('apa itu aplikasi') || lower.contains('info aplikasi')) {
      return '**Tentang SI-APPIK Dinas PUPR:**\n\n'
          'Layanan resmi untuk melaporkan dan memantau perbaikan jalan, jembatan, serta fasilitas umum di seluruh 15 kecamatan.\n\n'
          '• **Pemeriksaan Foto Otomatis:** Membantu memastikan kondisi kerusakan tercatat dengan jelas.\n'
          '• **2 Tipe Laporan:** **Titik** (< 500m) dan **Ruas** (≥ 500m).\n'
          '• **Peta Sebaran Terbuka:** Pantau langsung status perbaikan dari rumah.';
    }

    if (lower.contains('otp') || lower.contains('kode otp') || lower.contains('verifikasi otp')) {
      return '**Panduan Kode OTP:**\n\n'
          'Kode OTP adalah 6 digit kode verifikasi yang dikirim ke email Anda saat mendaftar akun atau mengatur ulang kata sandi.\n'
          'Jika belum masuk dalam 1 menit, silakan cek folder Spam/Promosi email Anda.';
    }

    if (lower.contains('password') || lower.contains('sandi') || lower.contains('reset')) {
      return '**Cara Mengubah Kata Sandi:**\n\n'
          '1. **Sudah Masuk:** Buka tab **Profil** -> pilih **Ubah Kata Sandi**.\n'
          '2. **Lupa Sandi:** Ketuk **"Lupa kata sandi?"** di halaman masuk lalu verifikasi dengan kode OTP email.';
    }

    if (lower.contains('beda') || lower.contains('ruas') || lower.contains('titik') || lower.contains('500') || lower.contains('panjang')) {
      return '**Perbedaan Tipe Titik vs Ruas:**\n\n'
          '1. **Titik (< 500 meter):**\n'
          '• Untuk lubang jalan, jembatan rusak, lampu jalan mati, atau fasilitas umum di satu lokasi.\n'
          '• Cukup menandai **1 titik lokasi** pada peta.\n\n'
          '2. **Ruas (≥ 500 meter):**\n'
          '• Khusus jalan rusak yang memanjang 500 meter atau lebih.\n'
          '• Tandai **Titik Awal** dan **Titik Akhir** di peta; panjang ruas dihitung otomatis.';
    }

    if (lower.contains('foto') || lower.contains('ai') || lower.contains('kamera') || lower.contains('vision')) {
      return '**Tips Mengambil Foto Laporan:**\n\n'
          '• Ambil foto di tempat terang dan langsung menghadap kerusakan.\n'
          '• Jaga jarak agar lubang atau kerusakan terlihat jelas beserta kondisi jalan sekitarnya.\n'
          '• Hindari foto buram atau foto wajah agar laporan cepat diverifikasi.';
    }

    if (lower.contains('sla') || lower.contains('lama') || lower.contains('alur') || lower.contains('proses') || lower.contains('waktu')) {
      return '**Perkiraan Waktu Penanganan (SLA):**\n\n'
          '1. **Pemeriksaan Awal Operator:** < 2 Jam Kerja\n'
          '2. **Perbaikan Jalan Berlubang:** Maksimal 48 Jam\n'
          '3. **Jembatan Darurat:** Maksimal 24 Jam\n'
          '4. **Fasilitas Umum Lainnya:** Maksimal 72 Jam';
    }

    if (lower.contains('kontak') || lower.contains('darurat') || lower.contains('112') || lower.contains('telepon')) {
      return '**Kontak Layanan & Darurat:**\n\n'
          '• **Call Center Darurat:** **112** (Siaga 24 Jam)\n'
          '• **Dinas PUPR:** (0405) 2321100';
    }

    if (lower.contains('adu-') ||
        lower.contains('tiket') ||
        lower.contains('spk') ||
        lower.contains('lacak') ||
        RegExp(r'\d{4}\/(?:titik|ruas|ringan|berat)\/\d{4}').hasMatch(lower)) {
      return '**Lacak Status Tiket Laporan:**\n\n'
          'Ketik nomor tiket Anda secara lengkap di kolom pesan (contoh: `0003/titik/2026` atau `0001/ruas/2026`) untuk melihat status penanganan terbarunya.';
    }

    return _isPetugas
        ? 'Halo **$_fieldRoleLabel**, saya siap membantu seputar:\n\n'
            '• Cara mengambil & memulai tugas lapangan\n'
            '• Tips foto bukti validasi & radius 50 meter\n'
            '• Aturan kuota 3 tugas aktif & target SLA\n'
            '• SOP teknis penambalan aspal\n'
            '• Pelacakan tiket (misal: `0003/titik/2026`)'
        : 'Halo! Saya siap membantu seputar:\n\n'
            '• Cara membuat laporan kerusakan\n'
            '• Perbedaan tipe **Titik** dan **Ruas**\n'
            '• Tips foto agar cepat diverifikasi\n'
            '• Perkiraan waktu penanganan (SLA)\n'
            '• Lacak nomor tiket (misal: `0003/titik/2026`)';
  }

  void _scrollToBottom() {
    Future.delayed(const Duration(milliseconds: 110), () {
      if (_scrollController.hasClients) {
        _scrollController.animateTo(
          _scrollController.position.maxScrollExtent,
          duration: const Duration(milliseconds: 260),
          curve: Curves.easeOutCubic,
        );
      }
    });
  }

  List<_QuickTopicCardData> get _topicCards {
    if (_isPetugas) {
      return const [
        _QuickTopicCardData(
          icon: LucideIcons.clipboardCheck,
          title: 'Mulai Tugas',
          subtitle: 'Cara ambil & mulai kerja',
          prompt: 'Bagaimana cara mengambil dan memulai tugas lapangan?',
          accent: AppColors.primary,
          tint: AppColors.primaryContainer,
        ),
        _QuickTopicCardData(
          icon: LucideIcons.camera,
          title: 'Foto Bukti',
          subtitle: 'Syarat validasi & 50m',
          prompt: 'Tips foto bukti validasi lapangan',
          accent: AppColors.statusCompleted,
          tint: AppColors.successTint,
        ),
        _QuickTopicCardData(
          icon: LucideIcons.clock,
          title: 'Kuota & SLA',
          subtitle: 'Batas 3 tugas & waktu',
          prompt: 'Jelaskan aturan kuota 3 tugas dan standar SLA',
          accent: AppColors.statusInProgress,
          tint: AppColors.warningTint,
        ),
        _QuickTopicCardData(
          icon: LucideIcons.wrench,
          title: 'SOP Perbaikan',
          subtitle: 'Standar tambal jalan',
          prompt: 'SOP teknis penambalan jalan berlubang',
          accent: AppColors.navy,
          tint: AppColors.controlFill,
        ),
      ];
    }

    return const [
      _QuickTopicCardData(
        icon: LucideIcons.camera,
        title: 'Cara Lapor',
        subtitle: 'Langkah mudah melapor',
        prompt: 'Bagaimana cara membuat laporan kerusakan?',
        accent: AppColors.primary,
        tint: AppColors.primaryContainer,
      ),
      _QuickTopicCardData(
        icon: LucideIcons.search,
        title: 'Lacak Tiket',
        subtitle: 'Cek progres laporan',
        prompt: 'Cara lacak status tiket aduan',
        accent: AppColors.statusCompleted,
        tint: AppColors.successTint,
      ),
      _QuickTopicCardData(
        icon: LucideIcons.route,
        title: 'Titik & Ruas',
        subtitle: 'Pilih tipe yang tepat',
        prompt: 'Apa beda tipe laporan Titik dan Ruas?',
        accent: AppColors.statusInProgress,
        tint: AppColors.warningTint,
      ),
      _QuickTopicCardData(
        icon: LucideIcons.clock,
        title: 'Waktu Proses',
        subtitle: 'Perkiraan perbaikan',
        prompt: 'Berapa lama standar waktu penanganan (SLA)?',
        accent: AppColors.navy,
        tint: AppColors.controlFill,
      ),
    ];
  }

  List<String> get _inlineChips {
    if (_isPetugas) {
      return const [
        'Cara mulai tugas',
        'Tips foto bukti',
        'Kuota 3 tugas',
        'SOP tambal aspal',
        'Lacak tiket',
      ];
    }
    return const [
      'Cara buat laporan',
      'Beda Titik vs Ruas',
      'Tips foto bagus',
      'Waktu penanganan',
      'Kontak 112',
    ];
  }

  String _formatClock(DateTime dt) {
    final h = dt.hour.toString().padLeft(2, '0');
    final m = dt.minute.toString().padLeft(2, '0');
    return '$h:$m';
  }

  @override
  Widget build(BuildContext context) {
    final hasConversation = _messages.isNotEmpty;

    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            V2FloatingHeader(
              title: _isPetugas ? 'Asisten Teknis' : 'Asisten SI-APPIK',
              actions: [
                if (hasConversation)
                  V2HeaderIconButton(
                    icon: LucideIcons.rotateCcw,
                    tooltip: 'Percakapan Baru',
                    onTap: _resetConversation,
                  ),
              ],
            ),

            // Area Percakapan atau Sambutan Ramah
            Expanded(
              child: hasConversation ? _buildChatList() : _buildWelcomeLanding(),
            ),

            // Chip Saran Cepat (hanya saat percakapan sudah berjalan)
            if (hasConversation)
              SizedBox(
                height: 40,
                child: ListView.separated(
                  scrollDirection: Axis.horizontal,
                  padding: const EdgeInsets.fromLTRB(16, 4, 16, 4),
                  itemCount: _inlineChips.length,
                  separatorBuilder: (_, __) => const SizedBox(width: 8),
                  itemBuilder: (_, idx) {
                    final label = _inlineChips[idx];
                    return InkWell(
                      onTap: () => _sendMessage(label),
                      borderRadius: BorderRadius.circular(999),
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 6),
                        decoration: BoxDecoration(
                          color: AppColors.controlFill,
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Center(
                          child: Text(
                            label,
                            style: GoogleFonts.plusJakartaSans(
                              fontSize: 11.5,
                              fontWeight: FontWeight.w700,
                              color: AppColors.primary,
                            ),
                          ),
                        ),
                      ),
                    );
                  },
                ),
              ),

            // Komposer Pesan Kontras Tinggi & Bersih
            Padding(
              padding: EdgeInsets.fromLTRB(
                16,
                8,
                16,
                widget.isKeyboardOpen ? 10 : 96,
              ),
              child: Container(
                padding: const EdgeInsets.fromLTRB(7, 6, 7, 6),
                decoration: BoxDecoration(
                  color: AppColors.surface,
                  borderRadius: BorderRadius.circular(999),
                  boxShadow: AppColors.cardShadow,
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Container(
                        height: 42,
                        padding: const EdgeInsets.symmetric(horizontal: 14),
                        decoration: BoxDecoration(
                          color: AppColors.controlFill,
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Center(
                          child: TextField(
                            controller: _messageController,
                            textInputAction: TextInputAction.send,
                            style: GoogleFonts.plusJakartaSans(
                              fontSize: 13.5,
                              color: AppColors.textPrimary,
                              fontWeight: FontWeight.w500,
                            ),
                            decoration: InputDecoration(
                              hintText: _isPetugas
                                  ? 'Tanya SOP, kuota tugas, atau nomor tiket...'
                                  : 'Ketik pertanyaan atau nomor tiket...',
                              hintStyle: GoogleFonts.plusJakartaSans(
                                fontSize: 12.5,
                                color: AppColors.textSecondary,
                              ),
                              border: InputBorder.none,
                              enabledBorder: InputBorder.none,
                              focusedBorder: InputBorder.none,
                              isDense: true,
                              contentPadding: EdgeInsets.zero,
                              filled: false,
                            ),
                            onSubmitted: (_) => _sendMessage(),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    InkWell(
                      onTap: (_hasInput && !_isLoading) ? () => _sendMessage() : null,
                      borderRadius: BorderRadius.circular(999),
                      child: AnimatedContainer(
                        duration: const Duration(milliseconds: 160),
                        width: 42,
                        height: 42,
                        decoration: BoxDecoration(
                          color: (_hasInput && !_isLoading)
                              ? AppColors.primary
                              : AppColors.controlFill,
                          shape: BoxShape.circle,
                        ),
                        child: Icon(
                          LucideIcons.arrowUp,
                          color: (_hasInput && !_isLoading)
                              ? Colors.white
                              : AppColors.textMuted,
                          size: 18,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildWelcomeLanding() {
    final firstName = _userName.isNotEmpty ? _userName.split(' ').first : '';
    final greeting = firstName.isNotEmpty ? 'Halo, $firstName' : 'Halo!';

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 16),
      children: [
        // Kartu Sambutan Editorial Terang (Selaras Beranda & Profil)
        SiAppikEntrance(
          onceKey: 'ai_welcome_hero',
          delayMs: 20,
          child: Container(
            decoration: BoxDecoration(
              color: AppColors.surface,
              borderRadius: BorderRadius.circular(22),
              boxShadow: AppColors.cardShadow,
            ),
            clipBehavior: Clip.antiAlias,
            child: Stack(
              children: [
                const Positioned.fill(
                  child: TopographicContourBackground(strokeColor: AppColors.primary),
                ),
                Padding(
                  padding: const EdgeInsets.all(20),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Container(
                            width: 42,
                            height: 42,
                            decoration: const BoxDecoration(
                              color: AppColors.primaryContainer,
                              shape: BoxShape.circle,
                            ),
                            child: Icon(
                              _isPetugas ? LucideIcons.hardHat : LucideIcons.sparkles,
                              color: AppColors.primary,
                              size: 20,
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  greeting,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: GoogleFonts.plusJakartaSans(
                                    fontSize: 12.5,
                                    fontWeight: FontWeight.w600,
                                    color: AppColors.textSecondary,
                                  ),
                                ),
                                const SizedBox(height: 1),
                                Text(
                                  _isPetugas
                                      ? 'Ada yang perlu dibantu di lapangan?'
                                      : 'Ada yang bisa kami bantu?',
                                  style: GoogleFonts.outfit(
                                    fontSize: 18,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.navy,
                                    height: 1.2,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      Text(
                        _isPetugas
                            ? 'Pilih topik di bawah atau ketik langsung pertanyaan seputar penugasan, foto validasi, SOP perbaikan, hingga lacak tiket.'
                            : 'Pilih topik bantuan di bawah, atau langsung ketik pertanyaan dan nomor tiket laporan Anda (misal: 0003/titik/2026).',
                        style: GoogleFonts.plusJakartaSans(
                          fontSize: 12.5,
                          color: AppColors.textBody,
                          height: 1.5,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 18),

        Padding(
          padding: const EdgeInsets.only(left: 4, bottom: 10),
          child: Text(
            'Topik Paling Sering Ditanyakan',
            style: GoogleFonts.outfit(
              fontSize: 14,
              fontWeight: FontWeight.w700,
              color: AppColors.textPrimary,
            ),
          ),
        ),

        // Grid 2x2 Kartu Topik Cepat yang Ramah & Mudah Diketuk
        SiAppikEntrance(
          onceKey: 'ai_topic_grid',
          delayMs: 60,
          child: Column(
            children: [
              Row(
                children: [
                  Expanded(child: _buildTopicCard(_topicCards[0])),
                  const SizedBox(width: 10),
                  Expanded(child: _buildTopicCard(_topicCards[1])),
                ],
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(child: _buildTopicCard(_topicCards[2])),
                  const SizedBox(width: 10),
                  Expanded(child: _buildTopicCard(_topicCards[3])),
                ],
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildTopicCard(_QuickTopicCardData topic) {
    return Container(
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(18),
        boxShadow: AppColors.cardShadow,
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: () => _sendMessage(topic.prompt),
          borderRadius: BorderRadius.circular(18),
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 36,
                  height: 36,
                  decoration: BoxDecoration(
                    color: topic.tint,
                    shape: BoxShape.circle,
                  ),
                  child: Icon(topic.icon, size: 17, color: topic.accent),
                ),
                const SizedBox(height: 11),
                Text(
                  topic.title,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: GoogleFonts.outfit(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: AppColors.textPrimary,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  topic.subtitle,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: GoogleFonts.plusJakartaSans(
                    fontSize: 11.5,
                    color: AppColors.textSecondary,
                    height: 1.35,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildChatList() {
    return ListView.builder(
      controller: _scrollController,
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
      itemCount: _messages.length + (_isLoading ? 1 : 0),
      itemBuilder: (context, index) {
        if (index == _messages.length) {
          return _buildTypingIndicator();
        }
        return _buildChatBubble(_messages[index]);
      },
    );
  }

  Widget _buildTypingIndicator() {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 32,
            height: 32,
            decoration: const BoxDecoration(
              color: AppColors.primaryContainer,
              shape: BoxShape.circle,
            ),
            child: Icon(
              _isPetugas ? LucideIcons.hardHat : LucideIcons.sparkles,
              color: AppColors.primary,
              size: 15,
            ),
          ),
          const SizedBox(width: 9),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
            decoration: const BoxDecoration(
              color: AppColors.surface,
              borderRadius: BorderRadius.only(
                topLeft: Radius.circular(18),
                topRight: Radius.circular(18),
                bottomLeft: Radius.circular(6),
                bottomRight: Radius.circular(18),
              ),
              boxShadow: AppColors.subtleShadow,
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                AnimatedBuilder(
                  animation: _typingDotsCtrl,
                  builder: (_, __) {
                    return Row(
                      mainAxisSize: MainAxisSize.min,
                      children: List.generate(3, (i) {
                        final phase = (_typingDotsCtrl.value * 3 - i) % 3;
                        final opacity = phase < 1.0 ? (0.35 + 0.65 * (1 - (phase - 0.5).abs() * 2).clamp(0.0, 1.0)) : 0.35;
                        return Container(
                          margin: EdgeInsets.only(right: i < 2 ? 4 : 0),
                          width: 6.5,
                          height: 6.5,
                          decoration: BoxDecoration(
                            color: AppColors.primary.withValues(alpha: opacity),
                            shape: BoxShape.circle,
                          ),
                        );
                      }),
                    );
                  },
                ),
                const SizedBox(width: 9),
                Text(
                  'Menyiapkan jawaban...',
                  style: GoogleFonts.plusJakartaSans(
                    fontSize: 12,
                    color: AppColors.textSecondary,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildChatBubble(ChatMessageModel msg) {
    final isUser = msg.isUser;
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Row(
        mainAxisAlignment: isUser ? MainAxisAlignment.end : MainAxisAlignment.start,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (!isUser) ...[
            Container(
              width: 32,
              height: 32,
              decoration: const BoxDecoration(
                color: AppColors.primaryContainer,
                shape: BoxShape.circle,
              ),
              child: Icon(
                _isPetugas ? LucideIcons.hardHat : LucideIcons.sparkles,
                color: AppColors.primary,
                size: 15,
              ),
            ),
            const SizedBox(width: 9),
          ],
          Flexible(
            child: Column(
              crossAxisAlignment: isUser ? CrossAxisAlignment.end : CrossAxisAlignment.start,
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 15, vertical: 12),
                  decoration: BoxDecoration(
                    color: isUser ? AppColors.primary : AppColors.surface,
                    borderRadius: BorderRadius.only(
                      topLeft: const Radius.circular(18),
                      topRight: const Radius.circular(18),
                      bottomLeft: Radius.circular(isUser ? 18 : 6),
                      bottomRight: Radius.circular(isUser ? 6 : 18),
                    ),
                    boxShadow: isUser ? null : AppColors.cardShadow,
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (!isUser) ...[
                        Text(
                          _isPetugas ? 'Asisten Teknis' : 'Asisten SI-APPIK',
                          style: GoogleFonts.outfit(
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            color: AppColors.primary,
                          ),
                        ),
                        const SizedBox(height: 5),
                      ],
                      FormattedMarkdownText(
                        msg.text,
                        style: GoogleFonts.plusJakartaSans(
                          color: isUser ? Colors.white : AppColors.textBody,
                          fontSize: 13.2,
                          height: 1.55,
                        ),
                        boldStyle: GoogleFonts.plusJakartaSans(
                          color: isUser ? Colors.white : AppColors.textPrimary,
                          fontWeight: FontWeight.w700,
                          fontSize: 13.2,
                          height: 1.55,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 4),
                Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      _formatClock(msg.time),
                      style: GoogleFonts.plusJakartaSans(
                        fontSize: 10.5,
                        color: AppColors.textMuted,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                    if (!isUser) ...[
                      const SizedBox(width: 10),
                      InkWell(
                        onTap: () {
                          Clipboard.setData(ClipboardData(text: msg.text.replaceAll('**', '')));
                          showV2Toast(
                            context,
                            message: 'Jawaban disalin',
                            type: V2ToastType.success,
                            duration: const Duration(seconds: 2),
                          );
                        },
                        borderRadius: BorderRadius.circular(6),
                        child: Padding(
                          padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const Icon(LucideIcons.copy, size: 11, color: AppColors.textSecondary),
                              const SizedBox(width: 4),
                              Text(
                                'Salin',
                                style: GoogleFonts.plusJakartaSans(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.textSecondary,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
              ],
            ),
          ),
          if (isUser) const SizedBox(width: 4),
        ],
      ),
    );
  }
}
