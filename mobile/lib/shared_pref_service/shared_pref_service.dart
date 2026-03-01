import 'dart:convert';
import 'dart:developer';

import 'package:my_engine_exam_mob/api_service/time_reponse.dart';
import 'package:my_engine_exam_mob/di.dart';
import 'package:shared_preferences/shared_preferences.dart';

class CacheKeys {
  static const String answers = 'answers';
  static const String examStartTime = 'exam_start_time';
  static const String examEndTime = 'exam_end_time';
  static const String examDuration = 'exam_duration';
  static const String offset = 'offset';
}

class SharedPrefService {
  static final SharedPrefService _instance = SharedPrefService._internal();
  factory SharedPrefService() => _instance;
  SharedPrefService._internal();

  Future<void> saveAnswers(Map<int, int> answers) async {
    // Convert the map to a JSON string and save it in shared preferences
    log('Saving answers: $answers');
    await di.get<SharedPreferences>().setString(
      CacheKeys.answers,
      jsonEncode(answers.map((key, value) => MapEntry(key.toString(), value))),
    );
  }

  Future<Map<int, int>> getAnswers() async {
    // Retrieve the JSON string from shared preferences and convert it back to a map
    final String? answersString = di.get<SharedPreferences>().getString(CacheKeys.answers);
    if (answersString != null) {
      final Map<String, dynamic> decodedMap = jsonDecode(answersString);
      return decodedMap.map((key, value) => MapEntry(int.parse(key), value as int));
    }
    return {};
  }

  Future<void> cacheExamTime(TimeReponse time) async {
    await Future.wait([
      di.get<SharedPreferences>().setString(CacheKeys.examStartTime, time.examStartTime.toString()),
      di.get<SharedPreferences>().setString(CacheKeys.examEndTime, time.examEndTime.toString()),
      di.get<SharedPreferences>().setInt(CacheKeys.examDuration, time.remainingDuration.inSeconds),
      di.get<SharedPreferences>().setInt(CacheKeys.offset, time.serverTime.difference(DateTime.now()).inSeconds),
    ]);
  }

  Future<({TimeReponse? time, Duration? offset})?> getCachedExamTime() async {
    final String? examStartTimeString = di.get<SharedPreferences>().getString(CacheKeys.examStartTime);
    final String? examEndTimeString = di.get<SharedPreferences>().getString(CacheKeys.examEndTime);
    final int? examDurationSeconds = di.get<SharedPreferences>().getInt(CacheKeys.examDuration);
    final int? offsetSeconds = di.get<SharedPreferences>().getInt(CacheKeys.offset);

    if (examStartTimeString != null &&
        examEndTimeString != null &&
        examDurationSeconds != null &&
        offsetSeconds != null) {
      return (
        time: TimeReponse(
          serverTime: DateTime.now().add(Duration(seconds: offsetSeconds)),
          examStartTime: DateTime.parse(examStartTimeString),
          examEndTime: DateTime.parse(examEndTimeString),
          remainingDuration: Duration(seconds: examDurationSeconds),
        ),
        offset: Duration(seconds: offsetSeconds),
      );
    }
    return null;
  }
}
