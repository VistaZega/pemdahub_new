import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:http/http.dart' as http;
import '../config/app_config.dart';
import '../storage/auth_storage.dart';

class ApiException implements Exception {
  final String message;
  final int? statusCode;

  ApiException(this.message, {this.statusCode});

  @override
  String toString() => message;
}

class ApiClient {
  static Future<Map<String, dynamic>> get(String path) async {
    return _send('GET', path);
  }

  static Future<Map<String, dynamic>> post(
    String path, {
    Map<String, dynamic>? body,
  }) async {
    return _send('POST', path, body: body);
  }

  static Future<Map<String, dynamic>> put(
    String path, {
    Map<String, dynamic>? body,
  }) async {
    return _send('PUT', path, body: body);
  }

  static Future<Map<String, dynamic>> delete(String path) async {
    return _send('DELETE', path);
  }

  static Future<Map<String, dynamic>> postMultipart(
    String path, {
    Map<String, String>? fields,
    String? filePath,
    String fileField = 'file',
  }) async {
    final token = await AuthStorage.getToken();
    final uri = Uri.parse('${AppConfig.baseUrl}$path');

    try {
      final request = http.MultipartRequest('POST', uri);
      request.headers['Accept'] = 'application/json';
      if (token != null && token.isNotEmpty) {
        request.headers['Authorization'] = 'Bearer $token';
      }
      if (fields != null) {
        request.fields.addAll(fields);
      }
      if (filePath != null && filePath.isNotEmpty) {
        request.files.add(await http.MultipartFile.fromPath(fileField, filePath));
      }

      final streamed = await request.send().timeout(const Duration(seconds: 45));
      final response = await http.Response.fromStream(streamed);
      final decoded = _decodeBody(response.body);

      if (response.statusCode >= 200 && response.statusCode < 300) {
        return decoded;
      }

      final message = (decoded['message'] as String?) ??
          'Gagal mengunggah data (${response.statusCode}).';
      throw ApiException(message, statusCode: response.statusCode);
    } on SocketException {
      throw ApiException('Tidak dapat terhubung ke internet. Periksa koneksi Anda.');
    } on TimeoutException {
      throw ApiException('Pengunggahan melebihi batas waktu. Coba lagi.');
    } on ApiException {
      rethrow;
    } catch (_) {
      throw ApiException('Terjadi gangguan saat mengunggah berkas.');
    }
  }

  static Future<Map<String, dynamic>> _send(
    String method,
    String path, {
    Map<String, dynamic>? body,
  }) async {
    final token = await AuthStorage.getToken();
    final uri = Uri.parse('${AppConfig.baseUrl}$path');

    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (token != null && token.isNotEmpty) 'Authorization': 'Bearer $token',
    };

    try {
      late http.Response response;
      if (method == 'POST') {
        response = await http
            .post(uri, headers: headers, body: jsonEncode(body ?? {}))
            .timeout(AppConfig.requestTimeout);
      } else if (method == 'PUT') {
        response = await http
            .put(uri, headers: headers, body: jsonEncode(body ?? {}))
            .timeout(AppConfig.requestTimeout);
      } else if (method == 'DELETE') {
        response = await http
            .delete(uri, headers: headers)
            .timeout(AppConfig.requestTimeout);
      } else {
        response = await http
            .get(uri, headers: headers)
            .timeout(AppConfig.requestTimeout);
      }

      final decoded = _decodeBody(response.body);
      if (response.statusCode >= 200 && response.statusCode < 300) {
        return decoded;
      }

      final message = (decoded['message'] as String?) ??
          'Terjadi kesalahan pada server (${response.statusCode}).';
      throw ApiException(message, statusCode: response.statusCode);
    } on SocketException {
      throw ApiException('Tidak dapat terhubung ke internet. Periksa koneksi Anda.');
    } on TimeoutException {
      throw ApiException('Koneksi ke server melebihi batas waktu. Coba lagi.');
    } on ApiException {
      rethrow;
    } catch (e) {
      throw ApiException('Terjadi gangguan saat memproses permintaan.');
    }
  }

  static Map<String, dynamic> _decodeBody(String raw) {
    if (raw.isEmpty) return {};
    try {
      final parsed = jsonDecode(raw);
      return parsed is Map<String, dynamic> ? parsed : {'data': parsed};
    } catch (_) {
      return {};
    }
  }
}
