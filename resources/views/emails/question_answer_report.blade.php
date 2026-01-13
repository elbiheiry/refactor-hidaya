@if(isset($user[0]))
<table>
    <thead>
        <tr>
            <th  colspan="{{ (count($question)+1)*2 }}">
                <h1>{!!ucfirst($questionType->title) !!}</h1>
            </th>
        </tr>
        <tr>
            <th  colspan="{{ (count($question)+1)*2 }}"></th>
        </tr>
        <tr>
            <th>
                <h4>Registration</h4>
            </th>
            <th>&nbsp;</th>
            @for($i=1; $i<=  count($question);$i++)
            <th>
                <h4>Question {{$i}}</h4>
            </th>
            <th></th>
            @endfor 
			<th>Date of submission</th>
        </tr>
    </thead>    
    <tbody>
        <tr>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <?php  $question_id=array(); ?>
            @foreach($question as $row)       
            <td>{!!ucfirst($row->title)!!}</td>
            <td></td>                                      
            @endforeach           
        </tr>
        <tr>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <?php  $question_id=array(); ?>
            @foreach($question as $row)
               <?php  $question_id[] = $row->id; ?>            
            <td></td>
            <td></td>                                      
            @endforeach 	
			<td></td>			
        </tr>
        @foreach($user as $key => $user)
        <tr>
            <td>{!!ucfirst($user->registration_code)!!}</td>
            <td></td>
                @for($i=0; $i<count($question_id);$i++)
                <?php  $answar_data  = $answar::where('user_id',$user->id)->where('question_type_id',$questionType->id)->where('question_id',$question_id[$i])->first();?> 
                    <td>
                        @if(isset($answar_data->question_type) && $answar_data->question_type=='MULTIPLE')                        
                        {!! isset($answar_data->getOption->answer)?$answar_data->getOption->answer:''!!}
                        @else
                        {!! isset($answar_data->answers)?$answar_data->answers:''!!}
                        @endif
						<?php $created_at =$answar_data->created_at; ?>
                    </td>
                    <td>&nbsp;</td>
                @endfor
				<td><?php echo isset($created_at)?date('M d, Y',strtotime($created_at)):'' ?></td>
				</tr>
            @endforeach 
    </tbody>   
</table>
@else
<table>
    <thead>
        <tr>
            <th  colspan="{{ (count($question)+1)*2 }}">
                <h1>{!!ucfirst($questionType->title) !!}</h1>
            </th>
        </tr>
        <tr>
            <th  colspan="{{ (count($question)+1)*2 }}">No Questionnaire Found</th>
        </tr>
    </thead>
</table>
@endif
