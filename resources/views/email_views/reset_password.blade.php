<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifcation-code</Verifcation-code></title>
</head>
<style>

      @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800;900&display=swap');

    body{

        font-family: 'Montserrat', sans-serif;
    }
    @media only screen and (max-width:767px) {

        table{

            padding: 10px !important;
        }
        .mainlogo,.userImage{

            width: 160px !important;
         
        }
    }
</style>
<body style="background-color: #fff;">
    <!--------->
    <div style="
        border-radius: 10px;
        box-shadow: 0px 0px 9px -6px #0274B0;
        background: #ffff;
        /* border: 1px solid #e1fff6; */
        max-width: 800px;
        width: 100%;
        margin: 30px auto;">
        <table width="100%" style="border: 1px solid #fff; padding: 40px 80px;margin:0 auto;border-spacing:0px;">
            <tbody style="border-spacing:0px;">

            <tr
            style="text-align:center; width:100%;font-size: 25px;font-family: 'Montserrat';color: #040100; font-weight: 500;line-height: 1.5;   font-weight: 700;">
                    <td style="display: contents;">Your reset password Code</td>
                </tr>
                <!-- <tr
                    style="height:50px;font-size: 30px;font-family: 'Montserrat';">
                    <td style="display: contents;">New notifications: 2 updates for you</td>
                </tr>
                <tr
                    style="height:50px;font-size: 22px;font-family: 'Montserrat';">
                    <td style="display: contents;"> noreply-email-Local Busines</td>
                </tr> -->
                <!-- <tbody style="border-spacing:0px; ">
                <tr style="width: 100%; display: flex;justify-content:center;align-items: center;    margin-bottom: 50px;">
                    <td style="width: 100%; display: contents;"> <img class="mainlogo" style="width: 160px;;" src="images/Group 2399 ().png" alt="img"></td>
                </tr>
            </tbody> -->
         
                <!-- <tr
                    style="text-align: center;font-size: 24px;font-family: 'Montserrat'; height: 80px;font-weight: 600;">
                    <td>Hi Rozer ,</td>
                </tr> -->
                <!-- <tr style="text-align: center;">
                    <td> <img style="width: 80px; margin: auto; margin:0px;" src="images/email ().png"
                            alt="img"></td>
                </tr> -->
                <!-- <tr
                    style="text-align: center;font-size: 18px;font-family: 'Montserrat';">
                    <td>We recently received a request to confirm your email id for your Local Busines account.</td>
                </tr> -->
                
                <!-- <tr
                style="text-align: center;font-size: 22px;font-family: 'Montserrat'; height: 40px;">
                <td><button style="color:#fff; width: 200px; border-radius:25px;font-size: 18px;font-family: 'malden-sans';background-color: #ee8fbc; padding: 10px 20px;margin:auto;border: none;">Open Local Busines</button>
                </td>
            </tr> -->
            
            <tr
            style="text-align:center; width:100%;font-size: 18px;font-family: 'Montserrat';color: #040100; font-weight: 500;line-height: 1.5;">
            <td style="padding: 20px 0px 10px;"> Hi, {{$data['name']}}  here is your password verification code.
       
        </td>
        </tr>
        <!-- <tr
        style="text-align:center; width:100%;font-size: 18px;font-family: 'Montserrat';">
        <td style="font-size: 22px; font-weight: 600;">3456</td>
    </tr> -->
        <tr
        style="height:60px;
        text-align: center;
        color: #040100;
        width: 100%;
        font-size: 35px;
        font-weight: 700;
        font-family: 'Montserrat';">
        <td>{{ $data['otp'] }}</td>
    </tr>
    <tr
        style="    text-align: center;
        width: 100%;
        color: #040100;
        font-size: 14px;
        font-family: 'Montserrat';
        font-weight: 400;">
        <td>Valid for 10 minutes only</td>
    </tr>
        <tr
        style="text-align:center;height: 30px; width:100%;font-size: 16px;font-family: 'Montserrat';">
       <td> <div style="border:1px solid #040100;"></div></td>
    </tr>
        <tr
        style="    text-align: center;
        width: 100%;
      
        font-size: 14px;
        color: #040100;
        font-family: 'Montserrat';
        font-weight: 400;">
        <td>Best regards</td>
    </tr>
  
            </tbody>
         </table>

    </div>
</body>

</html>