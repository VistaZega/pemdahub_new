import '../../core/network/api_client.dart';
import '../models/growth_portfolio_models.dart';

class GrowthPortfolioService {
  static Future<ExtracurricularOverviewData> getExtracurriculars() async {
    final res = await ApiClient.get('/student/extracurriculars');
    return ExtracurricularOverviewData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<String> claimExtracurricular(
    int id, {
    String? section,
    String? notes,
  }) async {
    final res = await ApiClient.post(
      '/student/extracurriculars/$id/claim',
      body: {
        if (section != null && section.isNotEmpty) 'section': section,
        if (notes != null && notes.isNotEmpty) 'notes': notes,
      },
    );
    return (res['message'] as String?) ??
        'Berhasil bergabung ke ekstrakurikuler.';
  }

  static Future<LmsCertificatesData> getCertificates() async {
    final res = await ApiClient.get('/student/lms/certificates');
    return LmsCertificatesData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<String> claimCertificate(int courseId) async {
    final res = await ApiClient.post('/student/lms/courses/$courseId/claim-certificate');
    return (res['message'] as String?) ?? 'Sertifikat berhasil diterbitkan.';
  }

  static Future<StudentDnaData> getDna() async {
    final res = await ApiClient.get('/student/dna');
    return StudentDnaData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<String> saveDnaDiagnostic(Map<String, dynamic> body) async {
    final res = await ApiClient.post('/student/dna/diagnostic', body: body);
    return (res['message'] as String?) ?? 'Asesmen minat berhasil disimpan.';
  }

  static Future<String> generateDnaAi() async {
    final res = await ApiClient.post('/student/dna/generate-ai');
    return (res['message'] as String?) ??
        'Analisis AI DNA Akademik berhasil diperbarui.';
  }

  static Future<SkillPassportData> getSkillPassport() async {
    final res = await ApiClient.get('/student/skill-passport');
    return SkillPassportData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? {},
    );
  }
}
