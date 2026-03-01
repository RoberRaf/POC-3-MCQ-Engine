import 'package:get_it/get_it.dart';
import 'package:my_engine_exam_mob/api_service/api_service.dart';
import 'package:shared_preferences/shared_preferences.dart';

final di = GetIt.instance;

Future<void> init() async {
  di.registerSingletonAsync<SharedPreferences>(() => SharedPreferences.getInstance());
  di.registerSingleton(ApiService());
  await Future.wait([di.getAsync<SharedPreferences>()]);
}
