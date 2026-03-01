import 'package:dio/dio.dart';
import 'package:my_engine_exam_mob/api_service/api_constants.dart';
import 'package:my_engine_exam_mob/api_service/time_reponse.dart';
import 'package:pretty_dio_logger/pretty_dio_logger.dart';
class ApiService {
  final Dio _dio;
  ApiService()
    : _dio = Dio(BaseOptions(baseUrl: ApiConstants.baseUrl))
        ..interceptors.add(PrettyDioLogger(responseBody: true, requestBody: true));

  Future<TimeReponse> postTime() async {
    try {
      final response = await _dio.post(ApiConstants.postTime);
      return TimeReponse.fromJson(response.data['data']);
    } on DioException catch (e) {
      throw ApiException('POST /time failed: ${e.message}');
    }
  }

  Future<TimeReponse> getTime() async {
    try {
      final response = await _dio.get(ApiConstants.getTime);
      return TimeReponse.fromJson(response.data['data']);
    } on DioException catch (e) {
      throw ApiException('GET /time failed: ${e.message}');
    }
  }
}

class ApiException implements Exception {
  const ApiException(this.message);
  final String message;

  @override
  String toString() => 'ApiException: $message';
}
