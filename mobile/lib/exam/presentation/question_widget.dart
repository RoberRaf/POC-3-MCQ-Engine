import 'package:flutter/material.dart';
import 'package:my_engine_exam_mob/exam/data/question_model.dart';

class QuestionWidget extends StatelessWidget {
  const QuestionWidget({super.key, required this.questionModel, required this.onOptionSelected, this.selected});
  final QuestionModel questionModel;
  final Function(int) onOptionSelected;
  final int? selected;
  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text(questionModel.question),
        ...List.generate(
          questionModel.options.length,
          (index) => ElevatedButton(
            onPressed: () {
              onOptionSelected(index);
            },
            style: ElevatedButton.styleFrom(backgroundColor: selected == index ? Colors.green : null),
            child: Text(questionModel.options[index]),
          ),
        ),
      ],
    );
  }
}
