import '../../core/network/api_client.dart';
import '../models/extras_models.dart';

class ExtrasService {
  static Future<List<FoundationLetterItem>> getLetters() async {
    final res = await ApiClient.get('/student/letters');
    final raw = (res['data'] as List<dynamic>?) ?? [];
    return raw
        .map((e) => FoundationLetterItem.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  static Future<FoundationLetterDetail> getLetterDetail(int id) async {
    final res = await ApiClient.get('/student/letters/$id');
    return FoundationLetterDetail.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<HallOfFameData> getLeaderboard() async {
    final res = await ApiClient.get('/student/leaderboard');
    return HallOfFameData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<SurveysOverviewData> getSurveys() async {
    final res = await ApiClient.get('/student/surveys');
    return SurveysOverviewData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<SurveyTakeData> getSurveyDetail(int id) async {
    final res = await ApiClient.get('/student/surveys/$id');
    return SurveyTakeData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<String> submitSurvey(
    int id,
    Map<String, dynamic> answers,
  ) async {
    final res = await ApiClient.post(
      '/student/surveys/$id/submit',
      body: {'answers': answers},
    );
    return (res['message'] as String?) ?? 'Survei berhasil dikirim.';
  }

  static Future<OsisOverviewData> getOsisOverview() async {
    final res = await ApiClient.get('/student/osis');
    return OsisOverviewData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<OsisVoteReceipt> submitOsisVote({
    required int electionId,
    required int candidateId,
  }) async {
    final res = await ApiClient.post(
      '/student/osis/vote',
      body: {
        'election_id': electionId,
        'candidate_id': candidateId,
      },
    );
    final data = (res['data'] as Map<String, dynamic>?) ?? {};
    return OsisVoteReceipt(
      message: (res['message'] as String?) ?? 'Suara Anda berhasil dicatat!',
      voteToken: data['vote_token'] as String?,
      candidateNumber: (data['candidate_number'] as num?)?.toInt() ?? 1,
      candidateName: (data['candidate_name'] as String?) ?? '-',
      votedAt: (data['voted_at'] as String?) ?? '',
    );
  }

  static Future<StudentAccountInfo> getAccountInfo() async {
    final res = await ApiClient.get('/student/account');
    return StudentAccountInfo.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<String> updateAccount({
    required String username,
    required String email,
    String? currentPassword,
    String? password,
    String? passwordConfirmation,
  }) async {
    final body = <String, dynamic>{
      'username': username,
      'email': email,
    };
    if (password != null && password.isNotEmpty) {
      body['current_password'] = currentPassword ?? '';
      body['password'] = password;
      body['password_confirmation'] = passwordConfirmation ?? '';
    }
    final res = await ApiClient.post('/student/account/update', body: body);
    return (res['message'] as String?) ?? 'Akun berhasil diperbarui.';
  }
}
